{{-- Cadre commun à tous les emails (repris de ModelesEmail.miseEnPage) : tableaux et styles en ligne pour Gmail, Outlook et mobiles. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="light">
  <title>Fly Logistics</title>
</head>
<body style="margin:0;padding:0;background:#eef2f7">
  {{-- Texte d'aperçu affiché sous le sujet dans la boîte de réception --}}
  <div style="display:none;max-height:0;overflow:hidden;opacity:0">{{ $apercu }}</div>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#eef2f7">
    <tr><td align="center" style="padding:24px 12px">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
             style="max-width:560px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;color:#1f2937">

        {{-- En-tête : logo + nom (logo joint à l'email, il s'affiche sans dépendre d'un site en ligne) --}}
        <tr><td bgcolor="#ffffff" style="border-radius:16px 16px 0 0;padding:20px 28px">
          <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
            <td style="padding-right:14px"><img src="{{ $message->embed(resource_path('images/logo-email.png')) }}" width="64" height="53" alt="Fly Logistics" style="display:block;border:0"></td>
            <td>
              <div style="font-size:22px;font-weight:bold;color:#003a7c;line-height:1.2">Fly Logistics</div>
              <div style="font-size:12px;color:#6b7280;letter-spacing:.3px">Chine → Cameroun · Aérien &amp; Maritime</div>
            </td>
          </tr></table>
        </td></tr>
        {{-- Bande aux couleurs du logo --}}
        <tr><td style="font-size:0;line-height:0">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
            <td height="5" bgcolor="#003a7c" width="50%"></td><td height="5" bgcolor="#f88a00" width="30%"></td><td height="5" bgcolor="#00a0e0" width="20%"></td>
          </tr></table>
        </td></tr>

        {{-- Contenu --}}
        <tr><td bgcolor="#ffffff" style="border-radius:0 0 16px 16px;padding:28px">
          {{ $slot }}
        </td></tr>

        {{-- Pied de page --}}
        <tr><td align="center" style="padding:20px 12px;font-size:12px;line-height:1.6;color:#6b7280">
          <strong style="color:#003a7c">Fly Logistics</strong> — Fret Chine → Cameroun<br>
          Douala · Yaoundé · Guangzhou · Yiwu<br>
          Besoin d'aide ? Contactez votre agence sur WhatsApp.<br>
          <span style="color:#9ca3af">Email envoyé automatiquement, merci de ne pas y répondre.</span>
        </td></tr>

      </table>
    </td></tr>
  </table>
</body>
</html>
