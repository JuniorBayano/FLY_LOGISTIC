@php
    use App\Services\FactureService as F;
@endphp
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"/><title>Facture {{ $colis->code }}</title>
<style>
  @page { size: A4; margin: 16mm 15mm 18mm 15mm; }
  * { box-sizing: border-box; }
  body { font-family: 'DejaVu Sans'; font-size: 9.5pt; color: #1f2937; margin: 0; }
  table { border-collapse: collapse; width: 100%; }
  .entete td { vertical-align: top; }
  .marque { font-size: 19pt; font-weight: bold; color: #003a7c; }
  .slogan { color: #6b7280; font-size: 8.5pt; }
  .titre { font-size: 22pt; font-weight: bold; color: #003a7c; text-align: right; letter-spacing: 1pt; }
  .meta { text-align: right; color: #4b5563; line-height: 1.6; }
  .tampon { display: inline-block; margin-top: 6pt; padding: 4pt 10pt; border-radius: 6pt; font-weight: bold;
            font-size: 10pt; border: 1.5pt solid; }
  .paye { color: #15803d; border-color: #15803d; background: #ecfdf3; }
  .apayer { color: #c2410c; border-color: #f88a00; background: #fff4e5; }
  .verif { color: #003a7c; border-color: #00a0e0; background: #e6f6fc; }
  .bande td { height: 4pt; padding: 0; }
  .blocs td { vertical-align: top; width: 50%; padding: 0; }
  .bloc { border: 1pt solid #e5e7eb; border-radius: 8pt; padding: 10pt 12pt; }
  .etiquette { font-size: 7.5pt; font-weight: bold; color: #6b7280; letter-spacing: .8pt; text-transform: uppercase; margin-bottom: 4pt; }
  .fort { font-weight: bold; color: #111827; font-size: 10.5pt; }
  .gris { color: #6b7280; }
  .detail th { background: #003a7c; color: #fff; font-size: 8pt; text-transform: uppercase; letter-spacing: .5pt;
               padding: 7pt 8pt; text-align: left; }
  .detail td { padding: 8pt; border-bottom: 1pt solid #eef2f7; }
  .detail .n { text-align: right; white-space: nowrap; }
  .total td { padding: 10pt 8pt; font-size: 12pt; font-weight: bold; color: #003a7c; background: #eef4fb; }
  .paiement { background: #fff8ec; border: 1pt solid #fcd9a6; border-radius: 8pt; padding: 10pt 12pt; }
  .op { display: inline-block; padding: 2pt 7pt; border-radius: 10pt; font-weight: bold; font-size: 8.5pt; }
  .om { background: #ffe8cc; color: #b45309; }
  .momo { background: #fff6cc; color: #7a5d00; }
  .note { font-size: 8pt; color: #6b7280; line-height: 1.5; }
</style></head>
<body>

<table class="entete"><tr>
  <td style="width:60%">
    <table><tr>
      @if ($logo)
        <td style="width:62pt"><img src="{{ $logo }}" style="width:56pt"/></td>
      @endif
      <td style="vertical-align:middle">
        <div class="marque">Fly Logistics</div>
        <div class="slogan">Fret Chine → Cameroun · Aérien &amp; Maritime</div>
        <div class="slogan">Douala · Yaoundé · Guangzhou · Yiwu</div>
      </td>
    </tr></table>
  </td>
  <td>
    <div class="titre">FACTURE</div>
    <div class="meta">N° <b>{{ $colis->code }}</b><br/>Émise le {{ $emiseLe }}</div>
    <div style="text-align:right">
      <span class="tampon {{ $paye ? 'paye' : ($enVerification ? 'verif' : 'apayer') }}">{{ $paye ? 'PAYÉE' : ($enVerification ? 'PAIEMENT EN VÉRIFICATION' : 'À PAYER') }}</span>
    </div>
  </td>
</tr></table>

<table class="bande" style="margin:12pt 0 14pt"><tr>
  <td style="width:50%;background:#003a7c"></td><td style="width:30%;background:#f88a00"></td><td style="width:20%;background:#00a0e0"></td>
</tr></table>

<table class="blocs"><tr>
  <td style="padding-right:6pt"><div class="bloc">
    <div class="etiquette">Facturé à</div>
    <div class="fort">{{ $client->nom }}</div>
    <div>Code client : <b>{{ $client->code }}</b></div>
    <div>WhatsApp : +237 {{ F::telephone($client->telephone) }}</div>
    <div class="gris">{{ $client->ville }}{{ $client->email ? ' · '.$client->email : '' }}</div>
  </div></td>
  <td style="padding-left:6pt"><div class="bloc">
    <div class="etiquette">Expédition</div>
    <div class="fort">{{ $colis->code }} · {{ $typeFret }}</div>
    <div>{{ $villeChine }} → {{ $agence->nom }}</div>
    <div>{{ $colis->cartons }} carton{{ $colis->cartons > 1 ? 's' : '' }} · reçu le {{ $emiseLe }}</div>
    <div class="gris">Retrait : {{ $agence->nom }}{{ $agence->adresse ? ' — '.$agence->adresse : '' }}</div>
  </div></td>
</tr></table>

<table class="detail" style="margin-top:14pt">
  <tr><th>Désignation</th><th class="n">Quantité</th><th class="n">Prix unitaire</th><th class="n">Montant</th></tr>
  <tr>
    <td><b>{{ $typeFret }}</b> — {{ $colis->description }}@if ($colis->special)<br/><span class="gris">Contenu : {{ $colis->contenu }}</span>@endif @if ($minimum)<br/><span class="gris">Minimum facturé (réel : {{ F::quantite($colis->quantite) }} {{ $unite }})</span>@endif</td>
    <td class="n">{{ F::quantite($colis->quantite_facturee) }} {{ $uniteQuantite }}</td>
    <td class="n">{{ F::fcfa($colis->tarif_applique) }} / {{ $unite }}</td>
    <td class="n">{{ F::fcfa($brut) }}</td>
  </tr>
  @if ($arrondi > 0)
    <tr><td class="gris">Arrondi à la centaine supérieure</td><td class="n"></td><td class="n"></td><td class="n">+ {{ F::fcfa($arrondi) }}</td></tr>
  @endif
  <tr><td class="gris">Frais de transit</td><td class="n"></td><td class="n"></td><td class="n">Inclus</td></tr>
</table>
<table class="total"><tr><td>{{ $paye ? 'Total payé' : 'Total à payer' }}</td><td style="text-align:right">{{ F::fcfa($colis->montant) }}</td></tr></table>

<div class="paiement" style="margin-top:16pt">
  <div class="etiquette" style="color:#b45309">{{ $paye ? 'Paiement reçu — merci !' : ($enVerification ? 'Paiement en vérification' : 'Comment payer') }}</div>
  @if ($paye)
    <div>Cette facture est réglée. Conservez-la comme justificatif.</div>
  @elseif ($enVerification)
    <div>Nous avons reçu votre preuve de paiement : elle est en cours de vérification. Vous serez prévenu sur WhatsApp dès sa validation.</div>
  @else
    <div>Envoyez <b>{{ F::fcfa($colis->montant) }}</b> au compte <b>{{ $parametres->nom_compte_paiement }}</b> :</div>
    <div style="margin-top:5pt"><span class="op om">Orange Money</span> <b>{{ F::telephone($parametres->numero_orange_money) }}</b>
      &#160;&#160; <span class="op momo">MTN MoMo</span> <b>{{ F::telephone($parametres->numero_mtn_momo) }}</b></div>
    <div style="margin-top:5pt" class="gris">Puis envoyez la capture du paiement depuis votre espace client (« Payer »).</div>
  @endif
</div>

<p class="note" style="margin-top:14pt">
  Stockage gratuit pendant {{ $parametres->jours_gratuits }} jours après l'arrivée à l'agence, puis {{ F::fcfa($parametres->stockage_par_jour) }} par jour et par colis.
  Présentez votre pièce d'identité au retrait. {{ $colis->valeur_declaree === null ? '' : 'Valeur déclarée de la marchandise : '.F::fcfa($colis->valeur_declaree).'.' }}
  Pour toute question, écrivez à votre agence sur WhatsApp en indiquant le code {{ $colis->code }}.
</p>
</body></html>
