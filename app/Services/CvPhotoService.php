<?php

namespace App\Services;

use App\Models\Cv;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Ảnh chân dung trên CV online: cắt vuông, thu nhỏ và lưu cùng disk riêng tư với tệp CV.
 *
 * Ảnh không có đường dẫn công khai; trang xem CV nhúng ảnh trực tiếp sau khi đã kiểm tra quyền xem CV.
 */
class CvPhotoService
{
    public const SIZE = 400;

    public const DIRECTORY = 'cvs/photos';

    /**
     * Lưu ảnh tải lên thành JPEG vuông SIZE x SIZE và trả về đường dẫn trên disk.
     */
    public function store(UploadedFile $file): string
    {
        $source = imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            throw new RuntimeException('Không đọc được ảnh tải lên.');
        }

        $source = $this->applyExifOrientation($source, $file->getRealPath());
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $photo = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255));
        imagecopyresampled($photo, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagejpeg($photo, null, 85);
        $jpeg = (string) ob_get_clean();

        $path = self::DIRECTORY.'/'.Str::uuid().'.jpg';
        Storage::disk(Cv::DISK)->put($path, $jpeg);

        return $path;
    }

    /**
     * Chép ảnh sang tệp mới (khi tạo bản sao CV) để xóa CV này không làm mất ảnh của CV kia.
     */
    public function duplicate(?string $path): ?string
    {
        $disk = Storage::disk(Cv::DISK);

        if (! $this->isPhotoPath($path) || ! $disk->exists($path)) {
            return null;
        }

        $copy = self::DIRECTORY.'/'.Str::uuid().'.jpg';
        $disk->copy($path, $copy);

        return $copy;
    }

    public function delete(?string $path): void
    {
        if ($this->isPhotoPath($path)) {
            Storage::disk(Cv::DISK)->delete($path);
        }
    }

    /**
     * Ảnh dạng data URI để nhúng thẳng vào trang CV (in ra PDF vẫn giữ ảnh).
     */
    public function dataUri(?string $path): ?string
    {
        $disk = Storage::disk(Cv::DISK);

        if (! $this->isPhotoPath($path) || ! $disk->exists($path)) {
            return null;
        }

        return 'data:image/jpeg;base64,'.base64_encode($disk->get($path));
    }

    /**
     * Chỉ chấp nhận tệp do dịch vụ này tạo ra trong thư mục ảnh CV.
     */
    protected function isPhotoPath(?string $path): bool
    {
        return $path !== null && preg_match('#^'.preg_quote(self::DIRECTORY, '#').'/[0-9a-f\-]{36}\.jpg$#', $path) === 1;
    }

    /**
     * Ảnh chụp từ điện thoại thường lưu chiều xoay trong EXIF: xoay lại cho đúng chiều trước khi cắt.
     */
    protected function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }
}
