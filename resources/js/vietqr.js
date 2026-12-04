// Vẽ chuỗi VietQR (tạo sẵn trên server) thành mã QR, không gọi dịch vụ ngoài.
import QRCode from 'qrcode';

document.querySelectorAll('canvas[data-vietqr-payload]').forEach((canvas) => {
    QRCode.toCanvas(canvas, canvas.dataset.vietqrPayload, {
        width: 260,
        margin: 1,
        errorCorrectionLevel: 'M',
    }).catch(() => {
        canvas.replaceWith(Object.assign(document.createElement('p'), {
            className: 'text-sm text-red-600',
            textContent: 'Không vẽ được mã QR. Vui lòng chuyển khoản theo thông tin bên dưới.',
        }));
    });
});
