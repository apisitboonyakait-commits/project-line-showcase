import Alpine from 'alpinejs';
import Swal from 'sweetalert2';
import bookingWorkspace from './admin/booking-workspace';
import { heroReel, initScrollReveal, roomCarousel } from './landing';
import liffApp from './liff';
import { adminSwal, adminToast } from './utils/admin-ui';

window.Alpine = Alpine;
window.Swal = Swal;
window.adminSwal = adminSwal;
window.adminToast = adminToast;
window.bookingWorkspace = bookingWorkspace;
window.heroReel = heroReel;
window.roomCarousel = roomCarousel;
window.liffApp = liffApp;

window.confirmAction = (event, title, text = '', confirmText = 'ยืนยันลบ') => {
    event.preventDefault();
    const form = event.target;

    adminSwal({
        title,
        text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'ยกเลิก',
        iconColor: '#FB7185',
        confirmButtonColor: '#E11D48',
    }).then((result) => {
        if (result.isConfirmed && form) {
            form.submit();
        }
    });

    return false;
};

Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScrollReveal);
} else {
    initScrollReveal();
}
