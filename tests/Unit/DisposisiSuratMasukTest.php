<?php

namespace Tests\Unit;

use App\Models\DisposisiSuratMasuk;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DisposisiSuratMasukTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/surat-masuk/disposisi/verifikasi/{token}', fn (string $token) => $token)
            ->name('suratMasuk.disposisi.verify');
    }

    public function test_it_marks_pimpinan_2_approval_as_submittable_to_pimpinan_1(): void
    {
        $disposisi = new DisposisiSuratMasuk([
            'status' => DisposisiSuratMasuk::STATUS_DISETUJUI_PIMPINAN_2,
        ]);

        $this->assertTrue($disposisi->isApprovedByPimpinan2());
        $this->assertTrue($disposisi->canBeSubmittedToPimpinan1());
        $this->assertSame('Disetujui Pimpinan 2', $disposisi->status_label);
    }

    public function test_it_treats_forwarded_status_as_pending_for_pimpinan_1(): void
    {
        $disposisi = new DisposisiSuratMasuk([
            'status' => DisposisiSuratMasuk::STATUS_DITERUSKAN_KE_PIMPINAN_1,
        ]);

        $this->assertTrue($disposisi->isPendingPimpinan1());
        $this->assertFalse($disposisi->canBeSubmittedToPimpinan1());
    }

    public function test_it_exposes_separate_verification_urls_for_each_pimpinan(): void
    {
        $disposisi = new DisposisiSuratMasuk([
            'approval_qr_token_pimpinan_2' => 'token-p2',
            'approval_qr_token' => 'token-p1',
        ]);

        $this->assertStringContainsString('token-p2', $disposisi->pimpinan_2_approval_verification_url);
        $this->assertStringContainsString('token-p1', $disposisi->pimpinan_1_approval_verification_url);
        $this->assertStringContainsString('token-p1', $disposisi->approval_verification_url);
    }

    public function test_it_falls_back_to_pimpinan_2_verification_url_when_final_approval_is_missing(): void
    {
        $disposisi = new DisposisiSuratMasuk([
            'approval_qr_token_pimpinan_2' => 'token-p2-only',
        ]);

        $this->assertNull($disposisi->pimpinan_1_approval_verification_url);
        $this->assertStringContainsString('token-p2-only', $disposisi->pimpinan_2_approval_verification_url);
        $this->assertStringContainsString('token-p2-only', $disposisi->approval_verification_url);
    }
}
