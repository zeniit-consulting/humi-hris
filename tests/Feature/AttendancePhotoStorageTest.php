<?php

namespace Tests\Feature;

use App\Support\AttendancePhoto;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToWriteFile;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class AttendancePhotoStorageTest extends TestCase
{
    public function test_failed_r2_write_falls_back_to_local_storage(): void
    {
        $public = Storage::fake('public');
        $r2 = Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $r2->shouldReceive('put')->once()->andReturn(false);
        Storage::set('r2', $r2);

        $url = AttendancePhoto::storePhoto('photo-binary', 'in', 42);
        $path = 'attendances/'.basename($url);

        $public->assertExists($path);
        $this->assertSame('photo-binary', $public->get($path));
        $this->assertSame($public->url($path), $url);
    }

    public function test_r2_storage_exception_also_falls_back_to_local_storage(): void
    {
        $public = Storage::fake('public');
        $r2 = Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $r2->shouldReceive('put')->once()->andThrow(UnableToWriteFile::atLocation('attendances/test.jpg', 'NoSuchBucket'));
        Storage::set('r2', $r2);

        $url = AttendancePhoto::storePhoto('photo-binary', 'out', 42);

        $this->assertSame('photo-binary', $public->get('attendances/'.basename($url)));
    }

    public function test_successful_r2_write_does_not_duplicate_photo_locally(): void
    {
        $public = Storage::fake('public');
        $r2 = Storage::fake('r2');

        $url = AttendancePhoto::storePhoto('photo-binary', 'in', 42);
        $path = 'attendances/'.basename($url);

        $r2->assertExists($path);
        $public->assertMissing($path);
        $this->assertSame($r2->url($path), $url);
    }

    public function test_failure_of_both_storage_targets_does_not_return_a_photo_url(): void
    {
        foreach (['r2', 'public'] as $name) {
            $disk = Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
            $disk->shouldReceive('put')->once()->andReturn(false);
            Storage::set($name, $disk);
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Foto absensi gagal disimpan. Silakan coba lagi.');
        AttendancePhoto::storePhoto('photo-binary', 'in', 42);
    }
}
