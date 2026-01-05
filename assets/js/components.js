/**
 * UI Components
 * Daybook Application
 */

const Components = {
    /**
     * Create modal dialog
     */
    createModal(options) {
        const { id, title, description, content, size = 'md', footer = '' } = options;
        const sizeClass = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl', xl: 'max-w-4xl' }[size] || 'max-w-lg';

        return `
            <div class="dialog-overlay" onclick="Components.closeModal('${id}')" id="${id}-overlay">
                <div class="dialog ${sizeClass}" onclick="event.stopPropagation()" id="${id}-dialog">
                    <div class="drawer-handle"></div>
                    <div class="dialog-header relative">
                        <h3 class="dialog-title">${title}</h3>
                        ${description ? `<p class="dialog-description">${description}</p>` : ''}
                        <button class="dialog-close" onclick="Components.closeModal('${id}')">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    <div class="dialog-content">${content}</div>
                    ${footer ? `<div class="dialog-footer">${footer}</div>` : ''}
                </div>
            </div>
        `;
    },

    /**
     * Close modal
     */
    closeModal(id) {
        const overlay = document.getElementById(id + '-overlay');
        const dialog = document.getElementById(id + '-dialog');

        if (overlay && dialog) {
            overlay.classList.add('closing');
            dialog.classList.add('closing');

            setTimeout(() => {
                overlay.remove();
                // Also try removing from containers
                $('#modals-container').empty();
                $(`#${id}-modal`).empty();
            }, 300);
        } else if (overlay) {
            overlay.remove();
        }
    },

    /**
     * Create confirmation dialog
     */
    async confirm(options) {
        const { title = 'Confirm', message, confirmText = 'Confirm', cancelText = 'Cancel', destructive = false } = options;

        return new Promise((resolve) => {
            const id = 'confirm-' + Utils.generateId();

            const modal = this.createModal({
                id,
                title,
                content: `<p class="text-muted-foreground">${message}</p>`,
                footer: `
                    <button class="btn btn-outline" onclick="Components.resolveConfirm('${id}', false)">${cancelText}</button>
                    <button class="btn ${destructive ? 'btn-destructive' : 'btn-primary'}" onclick="Components.resolveConfirm('${id}', true)">${confirmText}</button>
                `
            });

            // Store resolve function
            window['__confirm_' + id] = resolve;

            $('#modals-container').html(modal);
        });
    },

    /**
     * Resolve confirmation
     */
    resolveConfirm(id, result) {
        const resolve = window['__confirm_' + id];
        if (resolve) {
            resolve(result);
            delete window['__confirm_' + id];
        }
        this.closeModal(id);
    }
};

/**
 * Toast Notifications
 */
const Toast = {
    container: null,

    init() {
        this.container = document.getElementById('toast-container');
    },

    show(message, type = 'info', duration = 4000) {
        if (!this.container) this.init();

        const id = 'toast-' + Utils.generateId();
        const icons = {
            success: '<svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
            error: '<svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
            warning: '<svg class="w-5 h-5 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>',
            info: '<svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
        };

        // Trigger haptic feedback
        Utils.haptic(type);

        const toast = document.createElement('div');
        toast.id = id;
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            ${icons[type] || icons.info}
            <span class="toast-message">${Utils.escapeHtml(message)}</span>
            <button class="toast-close" onclick="Toast.dismiss('${id}')">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        `;

        this.container.appendChild(toast);

        if (duration > 0) {
            setTimeout(() => this.dismiss(id), duration);
        }

        return id;
    },

    dismiss(id) {
        const toast = document.getElementById(id);
        if (toast) {
            toast.style.animation = 'slideInRight 0.3s ease reverse';
            setTimeout(() => toast.remove(), 300);
        }
    },

    success(message, duration) { return this.show(message, 'success', duration); },
    error(message, duration) { return this.show(message, 'error', duration); },
    warning(message, duration) { return this.show(message, 'warning', duration); },
    info(message, duration) { return this.show(message, 'info', duration); }
};

// Make available globally
window.Components = Components;
window.Toast = Toast;
