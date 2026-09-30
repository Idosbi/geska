import './bootstrap';

import Alpine from 'alpinejs';

/*
| Fenêtre de confirmation (docs/regles-et-parcours.md, section 12) : demandée
| avant tout changement (statut, suppression, restitution, compte...).
| Affichée par le composant <x-confirm-dialog> du layout.
|
| Dans une vue : <form ... x-data @submit.prevent="$store.confirm.submit($el, {
|     title: 'Supprimer cette déclaration ?',
|     message: 'Elle sera retirée définitivement.',
|     subject: { name: 'iPhone 13', idLabel: 'IMEI', idValue: '3569...' },
|     confirmLabel: 'Supprimer', danger: true })">
*/
Alpine.store('confirm', {
    open: false,
    title: '',
    message: '',
    subject: null,
    confirmLabel: 'Confirmer',
    danger: false,
    resolve: null,

    ask({ title, message = '', subject = null, confirmLabel = 'Confirmer', danger = false }) {
        Object.assign(this, { open: true, title, message, subject, confirmLabel, danger });

        return new Promise((resolve) => { this.resolve = resolve; });
    },

    close(result) {
        this.open = false;
        if (this.resolve) {
            this.resolve(result);
            this.resolve = null;
        }
    },

    /** Envoie le formulaire seulement si l'utilisateur confirme */
    async submit(form, options) {
        if (await this.ask(options)) {
            form.submit();
        }
    },
});

/*
| Visionneuse plein écran des photos (bouton "Agrandir" du détail d'un objet).
| Affichée par le composant <x-image-viewer> du layout.
*/
Alpine.store('viewer', {
    url: null,

    show(url) {
        this.url = url;
    },

    close() {
        this.url = null;
    },
});

window.Alpine = Alpine;

Alpine.start();
