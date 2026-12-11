/**
 * Bouton d'action principal fixé en bas de l'écran sur téléphone / tablette, juste au-dessus de la barre de navigation
 * de l'admin (4rem + zone de sécurité de l'iPhone). Sur ordinateur, la page affiche son bouton à sa place habituelle.
 * La page doit garder de la place en bas (pb-24 lg:pb-0) pour que la barre ne cache pas son dernier contenu.
 */
export default function BarreActionMobile({ children }) {
  return (
    <div className="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-30 border-t border-line bg-white/95 px-4 py-3 shadow-[0_-4px_12px_rgb(0_0_0/0.04)] backdrop-blur lg:hidden">
      {children}
    </div>
  )
}
