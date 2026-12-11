import { createInertiaApp } from '@inertiajs/react'
import AdminLayout from './components/admin/AdminLayout'
import ClientLayout from './components/client/ClientLayout'

/**
 * Point d'entrée (remplace main.jsx + App.jsx de l'ancien frontend).
 * Les routes sont dans routes/web.php ; le layout dépend du dossier de la page.
 */
void createInertiaApp({
  pages: { path: './pages', extension: '.jsx' },
  title: (titre) => (titre ? `${titre} · Fly Logistics` : 'Fly Logistics'),
  layout: (nom) => {
    if (nom.startsWith('client/')) return ClientLayout
    if (nom.startsWith('admin/')) return AdminLayout
    return null
  },
  strictMode: true,
  progress: { color: '#f88a00' },
})
