const MAX_PHOTO_SIDE = 1600;

export const toJpeg = (canvas) => new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));

/**
 * Vẽ lại ảnh thành JPEG cạnh dài tối đa maxSide. Máy không đọc được ảnh thì gửi file gốc, server vẫn
 * kiểm tra.
 */
export const shrinkPhoto = async (file, maxSide = MAX_PHOTO_SIDE) => {
    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);

        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await toJpeg(canvas);

        return blob === null ? file : new File([blob], 'photo.jpg', { type: 'image/jpeg' });
    } catch {
        return file;
    }
};
