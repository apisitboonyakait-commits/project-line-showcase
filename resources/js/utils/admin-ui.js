import Swal from 'sweetalert2';

const OBSIDIAN_SWAL_BASE = {
    background: '#13131A',
    color: '#F4F4F6',
    reverseButtons: true,
    cancelButtonColor: '#252534',
    customClass: {
        popup: 'border border-white/10 rounded-2xl shadow-2xl',
        confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
        cancelButton: 'rounded-xl px-4 py-2 text-xs font-medium text-white',
    },
};

export function adminSwal(options = {}) {
    return Swal.fire({
        ...OBSIDIAN_SWAL_BASE,
        ...options,
        customClass: {
            ...OBSIDIAN_SWAL_BASE.customClass,
            ...(options.customClass || {}),
        },
    });
}

export function adminToast(message, icon = 'success') {
    return Swal.fire({
        toast: true,
        position: 'top-end',
        icon,
        title: message,
        showConfirmButton: false,
        timer: icon === 'success' ? 2800 : 4200,
        timerProgressBar: true,
        background: '#16161F',
        color: '#F4F4F6',
        customClass: {
            popup: 'border border-white/10 rounded-xl shadow-2xl text-xs',
        },
    });
}
