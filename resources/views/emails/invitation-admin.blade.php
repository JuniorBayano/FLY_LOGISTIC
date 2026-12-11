@component('emails.layout', ['apercu' => 'Votre compte administrateur est prêt : choisissez votre mot de passe.', 'message' => $message])
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#003a7c">Bienvenue dans l'équipe&nbsp;!</h1>
<p style="margin:0 0 12px">Bonjour <strong>{{ $nom }}</strong>,</p>
<p style="margin:0 0 20px"><strong>{{ $invitePar }}</strong> vous a créé un compte administrateur Fly Logistics.</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px">
  <tr><td bgcolor="#f3f6fa" style="border-radius:10px;padding:14px 18px;font-size:14px">
    <div style="color:#6b7280">Agence</div>
    <div style="font-weight:bold;color:#003a7c;margin-bottom:8px">{{ $agence }}</div>
    <div style="color:#6b7280">Identifiant de connexion</div>
    <div style="font-weight:bold;color:#003a7c">{{ $email }}</div>
  </td></tr>
</table>

<p style="margin:0 0 24px">Pour commencer, choisissez votre mot de passe&nbsp;:</p>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 24px">
  <tr><td align="center" bgcolor="#f88a00" style="border-radius:12px">
    <a href="{{ $lien }}" target="_blank"
       style="display:inline-block;padding:15px 32px;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:12px">
      Choisir mon mot de passe
    </a>
  </td></tr>
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px">
  <tr><td bgcolor="#e6f6fc" style="border-left:4px solid #00a0e0;border-radius:8px;padding:12px 16px;font-size:14px;color:#003a7c">
    ⏱&nbsp; Ce lien est valable <strong>{{ $jours }} jours</strong> et ne peut servir <strong>qu'une seule fois</strong>.
  </td></tr>
</table>

<p style="margin:0;padding-top:16px;border-top:1px solid #e5e7eb;font-size:13px;color:#6b7280">
  🔒 Chacune de vos actions sera enregistrée à votre nom et à votre agence.
  Ne partagez jamais votre mot de passe, même avec un collègue.
</p>
@endcomponent
