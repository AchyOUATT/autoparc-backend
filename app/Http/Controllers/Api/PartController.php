<?php

namespace App\Http\Controllers\Api;

use App\Support\PartnerOwnership;
use Illuminate\Validation\ValidationException;

use App\Enums\FitmentSource;
use App\Support\ConservationChassisFitment;
use App\Support\ConservationRestrictionsFitment;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePartRequest;
use App\Http\Resources\PartResource;
use App\Models\AppNotification;
use App\Models\ClientFcmToken;
use App\Models\CustomerNeed;
use App\Models\PartCategory;
use App\Models\OemNumber;
use App\Models\Part;
use App\Services\FcmService;
use App\Services\StockService;
use App\Support\EmplacementPartenaire;
use App\Support\FiltreActivationArticle;
use App\Support\FiltreCompatibiliteArticle;
use App\Support\PrixEffectif;
use App\Support\TriPublic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartController extends Controller
{
    public function __construct(
        protected StockService $stock,
        protected FcmService   $fcm,
    ) {}


    public function index(Request $request)
    {
        $parts = Part::query()
            ->when(! $request->user()?->isStaff(), fn ($query) => $query->visibleToPublic())
            // Les compatibilites sont chargees ici pour que la vignette de la
            // liste annonce les vehicules concernes. Sans elles, il fallait
            // ouvrir chaque fiche pour savoir si la piece pouvait convenir.
            // Trois requetes de plus pour la page entiere, pas une par piece.
            ->with([
                'category', 'manufacturer', 'oemNumbers', 'location', 'media', 'sellerAccount',
                'fitments.vehicleModel.brand',
            ])
            ->search($request->string('q')->toString() ?: null)
            ->when($request->filled('oem'), fn ($q) => $q->matchingOem($request->string('oem')->toString()))
            // Filtrer sur une categorie inclut ses descendantes. L'arbre compte
            // trois niveaux et aucune piece n'est rattachee a une racine :
            // une comparaison stricte sur « Freinage » ne renverrait donc
            // jamais rien, alors que c'est le niveau que l'utilisateur voit.
            ->when($request->filled('category_id'), fn ($q) => $q->whereIn(
                'part_category_id',
                PartCategory::descendantIds((int) $request->category_id)
            ))
            ->when($request->filled('manufacturer_id'), fn ($q) => $q->where('manufacturer_id', $request->manufacturer_id))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('condition'), fn ($q) => $q->where('condition', $request->condition))
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('is_available', true))
            ->when($request->boolean('low_stock'), fn ($q) => $q->lowStock())
            ->when($request->filled('price_max'), fn ($q) => PrixEffectif::filtrer($q, 'selling_price', '<=', $request->price_max))
            ->when($request->filled('location_id'), fn ($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('city'), fn ($q) => EmplacementPartenaire::filtrerParVille($q, $request->string('city')->toString()))
            ->tap(fn ($q) => FiltreActivationArticle::appliquer($q, $request))
            ->tap(fn ($q) => FiltreCompatibiliteArticle::appliquer($q, $request))
            ->tap(fn ($q) => TriPublic::appliquer($q, $request, TriPublic::articles(), 'name', 'asc'))
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return PartResource::collection($parts);
    }

    public function store(StorePartRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($request->user()?->isPartner()) {
            $data['owner_partner_account_id'] = PartnerOwnership::accountId($request->user());
            $data['partner_published_at'] = null;
        }

        $part = DB::transaction(function () use ($data) {
            $part = Part::create(collect($data)->except(['oem_numbers', 'fitments'])->all());

            $this->syncOemNumbers($part, $data['oem_numbers'] ?? []);

            foreach ($data['fitments'] ?? [] as $fitment) {
                $part->fitments()->create($this->declaree(
                    ConservationRestrictionsFitment::appliquer(ConservationChassisFitment::appliquer($fitment, []), []),
                ));
            }

            return $part;
        });

        // refresh() avant load() : meme defaut que dans AccessoryController,
        // ou il est explique en detail. `create()` rend l'instance construite
        // et non la ligne ecrite, donc un champ omis par la requete apparait
        // null dans la reponse alors que la base lui a applique son defaut —
        // `stock_quantity` porte `->default(0)` depuis la migration 000300.
        //
        // Le symptome ne s'est manifeste que sur les accessoires parce que les
        // pieces du catalogue ont ete publiees par des migrations, jamais par
        // le formulaire. Le chemin etait tout aussi casse ici.
        $part->refresh()->load(['category', 'manufacturer', 'oemNumbers', 'fitments']);

        if ($part->is_active && $part->owner_partner_account_id === null) {
            $this->notifyPartNeedMatch($part);
        }

        return (new PartResource($part))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Notifie les clients qui ont un besoin de type 'part' correspondant
     * à la catégorie et/ou au fabricant de la pièce nouvellement créée.
     */
    protected function notifyPartNeedMatch(Part $part): void
    {
        $needs = CustomerNeed::query()
            ->where('type', 'part')
            ->whereIn('status', ['pending', 'contacted'])
            ->whereNotNull('firebase_uid')
            ->where(function ($q) use ($part) {
                // Au moins un critère correspond
                $q->where(function ($sub) use ($part) {
                    if ($part->part_category_id) {
                        $sub->orWhere('part_category_id', $part->part_category_id);
                    }
                    if ($part->manufacturer_id) {
                        $sub->orWhere('need_manufacturer_id', $part->manufacturer_id);
                    }
                });
            })
            ->when($part->selling_price, fn ($q) =>
                $q->where(function ($sub) use ($part) {
                    $sub->whereNull('budget_max')
                        ->orWhere('budget_max', '>=', $part->selling_price);
                })
            )
            ->get();

        if ($needs->isEmpty()) {
            return;
        }

        $categoryName = $part->category?->name ?? 'pièce détachée';
        $title        = 'Pièce disponible !';
        $body         = "Une {$categoryName} vient d'être ajoutée : {$part->name}";
        $payload      = [
            'type'    => 'part_match',
            'part_id' => (string) $part->id,
        ];

        foreach ($needs as $need) {
            AppNotification::notifyClient($need->firebase_uid, 'part_match', $title, $body, $payload);
            $tokens = ClientFcmToken::tokensForUid($need->firebase_uid);
            $this->fcm->sendToTokens($tokens, $title, $body, $payload);
        }
    }

    public function show(Part $part): PartResource
    {
        if (! request()->user()?->isStaff()) {
            // visibleToPublic ne filtre is_active que pour les annonces
            // partenaires : une piece AutoParc inactive restait lisible.
            abort_if(! $part->is_active, 404);
            abort_unless(Part::visibleToPublic()->whereKey($part->id)->exists(), 404);
        }

        return new PartResource($part->load([
            'category', 'manufacturer', 'oemNumbers.brand', 'oemNumbers.fitments.vehicleModel.brand', 'oemNumbers.replacementRelations.to',
            'fitments.vehicleModel.brand', 'fitments.trim', 'fitments.engineType', 'donorVehicle', 'media', 'sellerAccount',
        ]));
    }

    public function update(StorePartRequest $request, Part $part): PartResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($part, $data) {
            // Verrou sur la pièce : les lignes en place sont lues dans la même
            // transaction que leur remplacement (état non périmé).
            $skuEnPlace = Part::query()->whereKey($part->getKey())->lockForUpdate()->value('sku');
            // Lignes en place, lues AVANT toute modification de la pièce : leur
            // empreinte historique dépend de la référence actuelle.
            $existantes = array_key_exists('fitments', $data)
                ? $part->fitments()->with(['vehicleModel', 'trim'])->get()
                : null;
            $part->update(collect($data)->except(['oem_numbers', 'fitments'])->all());

            if (array_key_exists('oem_numbers', $data)) {
                $this->syncOemNumbers($part, $data['oem_numbers'], replace: true);
            }

            // Remplacement total, et c'est volontaire : l'ecran d'edition
            // affiche la liste complete, celui qui enregistre repond donc de
            // chaque ligne qu'il y a laissee. Toute ligne conservee devient
            // une declaration, meme si elle avait ete fabriquee.
            if (array_key_exists('fitments', $data)) {
                $conserves = ConservationChassisFitment::index($existantes);
                $restrictions = ConservationRestrictionsFitment::index($existantes);
                // Lignes FINALES : celles qui seront écrites, conservation des
                // champs omis comprise. L'exception historique est contrôlée
                // sur elles, avant le remplacement (revue de Dot sur 1ef739b).
                $finales = [];
                foreach ($data['fitments'] as $rang => $fitment) {
                    $finales[$rang] = $this->declaree(
                        ConservationRestrictionsFitment::appliquer(
                            ConservationChassisFitment::appliquer($fitment, $conserves),
                            $restrictions,
                        ),
                    );
                }
                $erreurs = \App\Support\PreuvesHistoriques::doublonsApresConservation(
                    $existantes,
                    $finales,
                    $skuEnPlace,
                    array_key_exists('sku', $data) ? $data['sku'] : $skuEnPlace,
                );
                if ($erreurs !== []) {
                    throw ValidationException::withMessages($erreurs);
                }

                $part->fitments()->delete();
                foreach ($finales as $finale) {
                    $part->fitments()->create($finale);
                }
            }
        });

        return new PartResource($part->refresh()->load(['category', 'manufacturer', 'oemNumbers', 'fitments']));
    }

    /**
     * Marque une ligne de compatibilite comme saisie par un humain.
     *
     * L'origine est imposee apres les donnees recues, jamais avant : aucune
     * requete ne doit pouvoir faire passer sa saisie pour une fabrication,
     * ce qui la rendrait effacable par le recalcul du catalogue.
     *
     * @param  array<string, mixed>  $fitment
     * @return array<string, mixed>
     */
    private function declaree(array $fitment): array
    {
        $fitment = \App\Support\FitmentEvidence::stampValidator($fitment, request()->user()?->id);

        return array_merge($fitment, ['source' => FitmentSource::Declared]);
    }

    /** Bascule la disponibilité (disponible ↔ indisponible). */
    public function toggleAvailability(Part $part): JsonResponse
    {
        $part->update(['is_available' => ! $part->is_available]);

        return response()->json([
            'id'           => $part->id,
            'is_available' => $part->is_available,
        ]);
    }

    public function destroy(Part $part): JsonResponse
    {
        $part->delete();

        return response()->json(['message' => __('Piece archivee.')]);
    }

    /** Entree, sortie ou correction de stock. */
    public function adjustStock(Request $request, Part $part): PartResource
    {
        $data = $request->validate([
            'operation' => ['required', 'in:increase,decrease,set'],
            'quantity'  => ['required', 'integer', 'min:0'],
            'reason'    => ['nullable', 'string', 'max:180'],
        ]);

        match ($data['operation']) {
            'increase' => $this->stock->increase($part, $data['quantity'], $data['reason'] ?? null),
            'decrease' => $this->stock->decrease($part, $data['quantity'], $data['reason'] ?? null),
            'set'      => $this->stock->adjust($part, $data['quantity'], $data['reason'] ?? null),
        };

        return new PartResource($part->refresh());
    }

    /**
     * Cree ou reutilise les numeros OEM puis les rattache a la piece.
     * La normalisation garantit que 90915-YZZD4 et 90915YZZD4 pointent sur la meme entree.
     */
    protected function syncOemNumbers(Part $part, array $oemNumbers, bool $replace = false): void
    {
        $sync = [];

        foreach ($oemNumbers as $index => $entry) {
            $identity = [
                'normalized_number' => OemNumber::normalize($entry['number']),
                'brand_id' => $entry['brand_id'] ?? null,
            ];
            if (auth()->user()?->isPartner()) {
                // Recheck within the write transaction: a partner never creates shared references.
                $oem = OemNumber::where($identity)->first();
                if ($oem === null) {
                    throw ValidationException::withMessages([
                        'oem_numbers.'.$index.'.number' => __('Référence OEM non répertoriée : utilisez manufacturer_reference.'),
                    ]);
                }
            } else {
                $oem = OemNumber::firstOrCreate($identity, [
                    'number' => $entry['number'],
                    'label' => $entry['label'] ?? null,
                ]);
            }

            $sync[$oem->id] = ['is_primary' => $entry['is_primary'] ?? false];
        }

        $replace ? $part->oemNumbers()->sync($sync) : $part->oemNumbers()->syncWithoutDetaching($sync);
    }
}
