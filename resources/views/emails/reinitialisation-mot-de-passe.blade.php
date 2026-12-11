@component('emails.layout', ['apercu' => "Choisissez un nouveau mot de passe — lien valable {$minutes} minutes.", 'message' => $message])
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#003a7c">Choisissez un nouveau mot de passe</h1>
<p style="margin:0 0 12px">Bonjour <strong>{{ $nom }}</strong>,</p>
<p style="margin:0 0 24px">Vous avez demandé à changer le mot de passe de votre compte Fly Logistics.
  Touchez le bouton ci-dessous pour en choisir un nouveau.</p>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 24px">
  <tr><td align="center" bgcolor="#f88a00" style="border-radius:12px">
    <a href="{{ $lien }}" target="_blank"
       style="display:inline-block;padding:15px 32px;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:12px">
      Nouveau mot de passe
    </a>
  </td></tr>
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px">
  <tr><td bgcolor="#e6f6fc" style="border-left:4px solid #00a0e0;border-radius:8px;padding:12px 16px;font-size:14px;color:#003a7c">
    ⏱&nbsp; Ce lien est valable <strong>{{ $minutes }} minutes</strong> et ne peut servir <strong>qu'une seule fois</strong>.
  </td></tr>
</table>

<p style="margin:0;padding-top:16px;border-top:1px solid #e5e7eb;font-size:13px;color:#6b7280">
  🔒 Vous n'avez rien demandé ? Ignorez simplement cet email : votre mot de passe reste inchangé.
  Fly Logistics ne vous demandera jamais votre mot de passe par email ou WhatsApp.
</p>
@endcomponent
