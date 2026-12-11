import logo from '../assets/logo.png'

/** Logo officiel Fly Logistics — à utiliser partout dans l'application */
export default function Logo({ subtitle, small = false, className = '' }) {
  return (
    <div className={`flex items-center ${small ? 'gap-2' : 'gap-3'} ${className}`}>
      <img src={logo} alt="" className={small ? 'h-9 w-auto' : 'h-12 w-auto'} />
      <div className="leading-tight">
        <p className={`font-bold text-brand ${small ? 'text-base' : 'text-lg'}`}>Fly Logistics</p>
        {subtitle && <p className="text-[11px] font-semibold tracking-wider text-muted uppercase">{subtitle}</p>}
      </div>
    </div>
  )
}
