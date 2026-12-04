<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class DocumentTemplate extends Model
{
    use SoftDeletes;

    protected $table = 'document_templates';

    protected $fillable = [
        'code',
        'type',
        'name',
        'legal_version',
        'subtitle',
        'legal_basis',
        'clauses',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'clauses' => 'array',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public const TYPES = [
        'contract' => 'Hợp đồng Lao động Điện tử',
        'overtime' => 'Tờ trình & Phiếu đăng ký Làm thêm giờ (OT)',
    ];

    /**
     * Danh sách các biến trộn tự động (Dynamic Placeholders) hỗ trợ trong điều khoản
     */
    public const PLACEHOLDERS = [
        '{{TEN_CONG_TY}}' => 'Tên đầy đủ Doanh nghiệp (Bên A)',
        '{{PHONG_HCNS}}' => 'Tên Phòng Hành chính - Nhân sự',
        '{{DIA_CHI_CONG_TY}}' => 'Địa chỉ trụ sở chính Công ty',
        '{{NGUOI_DAI_DIEN}}' => 'Họ tên Người đại diện Bên A',
        '{{HO_TEN_NLD}}' => 'Họ tên Người lao động (Bên B)',
        '{{MA_NV}}' => 'Mã nhân viên',
        '{{PHONG_BAN}}' => 'Tên Phòng ban công tác',
        '{{MA_PHONG_BAN}}' => 'Mã Phòng ban',
        '{{CHUC_VU}}' => 'Chức danh / Chức vụ chuyên môn',
        '{{TRUONG_BO_PHAN}}' => 'Tên Trưởng bộ phận quản lý trực tiếp',
        '{{LOAI_HOP_DONG}}' => 'Loại Hợp đồng lao động',
        '{{NGAY_BAT_DAU}}' => 'Ngày bắt đầu hiệu lực hợp đồng',
        '{{NGAY_KET_THUC}}' => 'Ngày hết hạn hợp đồng (hoặc Không xác định thời hạn)',
        '{{LUONG_CO_BAN}}' => 'Mức lương cơ bản theo hợp đồng (VNĐ)',
        '{{GIO_LAM_VIEC}}' => 'Khung thời giờ làm việc chuẩn của Công ty',
        '{{NGAY_TRA_LUONG}}' => 'Kỳ hạn & hình thức trả lương',
    ];

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'document_template_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /**
     * Lấy mẫu mặc định theo loại văn bản (tự fallback chuẩn Luật VN nếu DB chưa có)
     */
    public static function defaultFor(string $type = 'contract'): self
    {
        try {
            if (Schema::hasTable('document_templates')) {
                $template = self::where('type', $type)
                    ->where('is_active', true)
                    ->orderByDesc('is_default')
                    ->latest('id')
                    ->first();

                if ($template) {
                    return $template;
                }
            }
        } catch (\Throwable) {
            // Fallback
        }

        if ($type === 'overtime') {
            return new self(self::defaultOvertimeTemplateData());
        }

        return new self(self::defaultContractTemplateData());
    }

    /**
     * Trộn các biến {{...}} trong văn bản điều khoản thành dữ liệu thật
     */
    public static function renderText(?string $text, array $variables): string
    {
        if (!$text) {
            return '';
        }

        return strtr($text, $variables);
    }

    /**
     * Mảng căn cứ pháp lý tách theo dòng
     */
    public static function parseLines(?string $text, array $variables = []): array
    {
        $rendered = self::renderText($text, $variables);
        $lines = preg_split('/\r\n|\r|\n/', trim($rendered)) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
    }

    /**
     * Mẫu Hợp đồng Lao động chuẩn đầy đủ 10 Điều khoản theo Pháp luật Lao động Việt Nam hiện hành
     */
    public static function defaultContractTemplateData(): array
    {
        return [
            'code' => 'HDLD-VN-2025',
            'type' => 'contract',
            'name' => 'Mẫu Hợp đồng Lao động Chuẩn Pháp luật Việt Nam (Đủ 10 Điều khoản)',
            'legal_version' => 'BLLĐ 45/2019/QH14 • Luật BHXH 41/2024/QH15 • Luật GDĐT 20/2023/QH15',
            'subtitle' => '(Ban hành theo Điều 21 Bộ luật Lao động 2019 & Thông tư 10/2020/TT-BLĐTBXH — Loại: {{LOAI_HOP_DONG}})',
            'legal_basis' => implode("\n", [
                '- Căn cứ Bộ luật Lao động nước Cộng hòa Xã hội Chủ nghĩa Việt Nam số 45/2019/QH14 ngày 20/11/2019;',
                '- Căn cứ Luật Bảo hiểm xã hội số 41/2024/QH15, Luật Bảo hiểm y tế và Luật Việc làm hiện hành;',
                '- Căn cứ Luật Giao dịch điện tử số 20/2023/QH15 quy định về giá trị pháp lý của hợp đồng điện tử và chữ ký điện tử;',
                '- Căn cứ Nghị định số 145/2020/NĐ-CP và Thông tư số 10/2020/TT-BLĐTBXH quy định chi tiết nội dung hợp đồng lao động;',
                '- Căn cứ Nội quy lao động, Quy chế tổ chức hoạt động của {{TEN_CONG_TY}} và nhu cầu thỏa thuận của hai bên.',
            ]),
            'clauses' => [
                [
                    'title' => 'ĐIỀU 1: LOẠI HỢP ĐỒNG, THỜI HẠN, CÔNG VIỆC VÀ ĐỊA ĐIỂM LÀM VIỆC',
                    'content' => "1.1. Loại hợp đồng lao động: {{LOAI_HOP_DONG}} (theo Điều 20 Bộ luật Lao động 2019).\n"
                        . "1.2. Thời hạn hợp đồng: Bắt đầu từ ngày {{NGAY_BAT_DAU}} đến {{NGAY_KET_THUC}}.\n"
                        . "1.3. Địa điểm làm việc: Trụ sở chính tại {{DIA_CHI_CONG_TY}} hoặc các văn phòng/địa điểm công tác theo điều động hợp pháp của Bên A.\n"
                        . "1.4. Bộ phận công tác & Chức danh chuyên môn: Phòng {{PHONG_BAN}} (Mã: {{MA_PHONG_BAN}}) — Chức danh: {{CHUC_VU}}.\n"
                        . "1.5. Nhiệm vụ công việc: Thực hiện đầy đủ công việc chuyên môn theo Bản mô tả công việc của vị trí {{CHUC_VU}} dưới sự quản lý, điều hành trực tiếp của Trưởng bộ phận ({{TRUONG_BO_PHAN}}).",
                ],
                [
                    'title' => 'ĐIỀU 2: THỜI GIỜ LÀM VIỆC, THỜI GIỜ NGHỈ NGƠI VÀ LÀM THÊM GIỜ (OT)',
                    'content' => "2.1. Thời giờ làm việc bình thường: {{GIO_LAM_VIEC}} (tuân thủ Điều 105 Bộ luật Lao động 2019, không quá 08 giờ/ngày và 48 giờ/tuần).\n"
                        . "2.2. Nghỉ hàng tuần, nghỉ lễ Tết và nghỉ phép năm: Người lao động được nghỉ hàng tuần theo lịch công ty, nghỉ lễ Tết hưởng nguyên lương theo Điều 112 BLLĐ 2019, và nghỉ hằng năm từ 12 ngày làm việc đối với người làm công việc trong điều kiện bình thường (Điều 113 BLLĐ 2019).\n"
                        . "2.3. Chấm công & Làm thêm giờ (Overtime): Bên B có trách nhiệm thực hiện chấm công hằng ngày trên hệ thống HR Workplace. Khi có yêu cầu làm thêm giờ theo Điều 107 BLLĐ 2019 (không quá 40 giờ/tháng và 200 giờ/năm), hai bên thực hiện đăng ký và ký duyệt Tờ trình OT điện tử 2 cấp trên hệ thống.",
                ],
                [
                    'title' => 'ĐIỀU 3: TIỀN LƯƠNG, PHỤ CẤP, KỲ HẠN TRẢ LƯƠNG VÀ CHẾ ĐỘ NÂNG LƯƠNG',
                    'content' => "3.1. Mức lương chính (lương cơ bản theo công việc/chức danh): {{LUONG_CO_BAN}} / tháng (đảm bảo không thấp hơn mức lương tối thiểu vùng theo Nghị định hiện hành của Chính phủ).\n"
                        . "3.2. Phụ cấp lương & Các khoản bổ sung: Hưởng phụ cấp ăn trưa, gửi xe, điện thoại, thưởng hiệu quả công việc (KPI) và thưởng lễ Tết theo Quy chế lương thưởng của {{TEN_CONG_TY}}.\n"
                        . "3.3. Tiền lương làm thêm giờ (OT): Thực hiện đúng Điều 98 BLLĐ 2019 — ít nhất bằng 150% vào ngày thường, 200% vào ngày nghỉ hằng tuần và 300% vào ngày nghỉ lễ, Tết, ngày nghỉ có hưởng lương.\n"
                        . "3.4. Hình thức & Kỳ hạn trả lương: {{NGAY_TRA_LUONG}} trên cơ sở Bảng tổng hợp chấm công, nghỉ phép và giờ OT đã được {{PHONG_HCNS}} chốt cuối tháng.\n"
                        . "3.5. Chế độ nâng bậc, nâng lương: Được xem xét đánh giá định kỳ 01 lần/năm hoặc đột xuất căn cứ năng lực, mức độ hoàn thành KPI và tình hình kinh doanh của Công ty.",
                ],
                [
                    'title' => 'ĐIỀU 4: TRANG BỊ PHƯƠNG TIỆN LÀM VIỆC, BẢO HỘ LAO ĐỘNG VÀ ĐÀO TẠO',
                    'content' => "4.1. Trang bị phương tiện & Tài sản làm việc: Bên A cấp phát máy tính, thiết bị, thẻ từ và công cụ cần thiết phục vụ công việc (ghi nhận trên phân hệ Quản lý Tài sản Hành chính). Bên B có trách nhiệm bảo quản và hoàn trả nguyên trạng khi chấm dứt hợp đồng.\n"
                        . "4.2. An toàn, vệ sinh lao động: Hai bên tuân thủ nghiêm quy định về an toàn, vệ sinh lao động, phòng cháy chữa cháy tại nơi làm việc.\n"
                        . "4.3. Đào tạo, bồi dưỡng nâng cao trình độ: Bên B được tham gia các khóa đào tạo nội bộ hoặc bên ngoài do Bên A tổ chức/tài trợ theo chính sách phát triển nhân sự từng thời kỳ.",
                ],
                [
                    'title' => 'ĐIỀU 5: BẢO HIỂM XÃ HỘI, BẢO HIỂM Y TẾ, BẢO HIỂM THẤT NGHIỆP VÀ THUẾ TNCN',
                    'content' => "5.1. Bảo hiểm bắt buộc: Hai bên có trách nhiệm trích nộp đầy đủ Bảo hiểm xã hội (BHXH), Bảo hiểm y tế (BHYT), Bảo hiểm thất nghiệp (BHTN) và Bảo hiểm tai nạn lao động theo đúng tỷ lệ và mức đóng quy định tại Luật BHXH số 41/2024/QH15 và các văn bản hướng dẫn thi hành.\n"
                        . "5.2. Thuế thu nhập cá nhân (TNCN): Bên A thực hiện khấu trừ tại nguồn, kê khai và nộp thay thuế TNCN (nếu phát sinh) cho Bên B theo quy định của Luật Thuế TNCN hiện hành.",
                ],
                [
                    'title' => 'ĐIỀU 6: QUYỀN VÀ NGHĨA VỤ CỦA NGƯỜI LAO ĐỘNG (BÊN B)',
                    'content' => "6.1. Quyền lợi: Được hưởng đầy đủ tiền lương, thưởng, chế độ bảo hiểm, phúc lợi và môi trường làm việc minh bạch, bình đẳng theo pháp luật lao động và nội quy Công ty.\n"
                        . "6.2. Nghĩa vụ: Hoàn thành công việc đã cam kết trong hợp đồng; chấp hành Nội quy lao động, kỷ luật giờ giấc chấm công, tuân theo sự điều hành hợp pháp của Bên A; thực hiện đầy đủ nghĩa vụ bảo mật và bàn giao tài sản, hồ sơ khi nghỉ việc.",
                ],
                [
                    'title' => 'ĐIỀU 7: QUYỀN VÀ NGHĨA VỤ CỦA NGƯỜI SỬ DỤNG LAO ĐỘNG (BÊN A)',
                    'content' => "7.1. Nghĩa vụ: Bảo đảm việc làm, thanh toán đầy đủ và đúng thời hạn tiền lương và các chế độ quyền lợi hợp pháp cho Bên B; tôn trọng danh dự, nhân phẩm của Người lao động.\n"
                        . "7.2. Quyền hạn: Quản lý, điều hành, đánh giá hiệu suất công việc; tạm thời điều chuyển công tác (theo Điều 29 BLLĐ 2019), khen thưởng, xử lý kỷ luật lao động hoặc chấm dứt hợp đồng theo đúng trình tự pháp luật.",
                ],
                [
                    'title' => 'ĐIỀU 8: KỶ LUẬT LAO ĐỘNG, TRÁCH NHIỆM VẬT CHẤT VÀ BẢO MẬT THÔNG TIN',
                    'content' => "8.1. Kỷ luật lao động: Áp dụng theo Nội quy lao động của Công ty và các hình thức xử lý kỷ luật quy định tại Điều 124 Bộ luật Lao động 2019 (Khiển trách; Kéo dài thời hạn nâng lương không quá 06 tháng; Cách chức; Sa thải).\n"
                        . "8.2. Bảo mật thông tin (NDA): Trong thời gian làm việc và sau khi nghỉ việc, Bên B cam kết không tiết lộ bí mật kinh doanh, mã nguồn, dữ liệu khách hàng, thông tin tài chính và tài liệu nội bộ của {{TEN_CONG_TY}} cho bên thứ ba nếu chưa có sự đồng ý bằng văn bản của Bên A.",
                ],
                [
                    'title' => 'ĐIỀU 9: SỬA ĐỔI, BỔ SUNG, TẠM HOÃN VÀ CHẤM DỨT HỢP ĐỒNG LAO ĐỘNG',
                    'content' => "9.1. Sửa đổi, bổ sung: Mọi thay đổi về chức danh, mức lương hoặc điều khoản hợp đồng được hai bên thỏa thuận bằng Phụ lục Hợp đồng điện tử có giá trị pháp lý như hợp đồng chính.\n"
                        . "9.2. Quyền đơn phương chấm dứt hợp đồng & Thời hạn báo trước (Điều 35 & Điều 36 BLLĐ 2019): Các bên phải thông báo trước ít nhất 45 ngày (HĐ không xác định thời hạn), ít nhất 30 ngày (HĐ xác định thời hạn từ 12–36 tháng) hoặc ít nhất 03 ngày làm việc (HĐ thử việc / dưới 12 tháng).\n"
                        . "9.3. Nghĩa vụ bàn giao khi chấm dứt hợp đồng (Offboarding): Trước ngày nghỉ việc cuối cùng, Bên B phải hoàn tất bàn giao công việc, tài liệu và toàn bộ Tài sản/Thiết bị công ty đã cấp phát cho {{PHONG_HCNS}}. Trong vòng 14 ngày làm việc kể từ ngày chấm dứt, hai bên thanh toán đầy đủ mọi quyền lợi liên quan theo Điều 48 BLLĐ 2019.",
                ],
                [
                    'title' => 'ĐIỀU 10: GIẢI QUYẾT TRANH CHẤP LAO ĐỘNG VÀ HIỆU LỰC THI HÀNH',
                    'content' => "10.1. Giải quyết tranh chấp: Mọi tranh chấp phát sinh từ hợp đồng này trước hết được giải quyết thông qua thương lượng, hòa giải trên tinh thần thiện chí. Trường hợp không thỏa thuận được, một trong hai bên có quyền yêu cầu Hòa giải viên lao động hoặc Tòa án nhân dân có thẩm quyền giải quyết theo quy định pháp luật.\n"
                        . "10.2. Giá trị pháp lý của Hợp đồng Điện tử: Hợp đồng này được giao kết dưới hình thức thông điệp dữ liệu có xác thực chữ ký điện tử của cả hai bên trên hệ thống nội bộ của {{TEN_CONG_TY}}, có giá trị pháp lý như hợp đồng lao động bằng văn bản theo Điều 14 Bộ luật Lao động 2019 và Luật Giao dịch điện tử 2023. Hợp đồng có hiệu lực kể từ ngày {{NGAY_BAT_DAU}}.",
                ],
            ],
            'is_default' => true,
            'is_active' => true,
        ];
    }

    /**
     * Mẫu Tờ trình & Phiếu đăng ký Làm thêm giờ (OT) chuẩn Pháp luật Việt Nam
     */
    public static function defaultOvertimeTemplateData(): array
    {
        return [
            'code' => 'OT-VN-2025',
            'type' => 'overtime',
            'name' => 'Mẫu Tờ trình & Phiếu Đăng ký Làm thêm giờ (Chuẩn Điều 107 BLLĐ 2019)',
            'legal_version' => 'Điều 98 & Điều 107 Bộ luật Lao động 45/2019/QH14',
            'subtitle' => '(Bản điện tử trình ký 2 cấp: Trưởng bộ phận chuyên môn & {{PHONG_HCNS}})',
            'legal_basis' => implode("\n", [
                '- Căn cứ Điều 98 và Điều 107 Bộ luật Lao động số 45/2019/QH14 về quy định làm thêm giờ và tiền lương làm thêm giờ;',
                '- Căn cứ Quy chế chấm công, tính giờ làm thêm của {{TEN_CONG_TY}}.',
            ]),
            'clauses' => [
                [
                    'title' => 'IV. CAM KẾT CỦA NGƯỜI LAO ĐỘNG & ĐÁNH GIÁ CỦA TRƯỞNG BỘ PHẬN',
                    'content' => "1. Người lao động hoàn toàn tự nguyện đồng ý làm thêm giờ theo Điều 107 BLLĐ 2019, cam kết làm việc đúng khung giờ đã đăng ký, tuân thủ an toàn lao động và hoàn thành 100% sản phẩm bàn giao tại Mục III.\n"
                        . "2. Trưởng bộ phận chuyên môn chịu trách nhiệm phân công, giám sát thực tế và nghiệm thu kết quả làm thêm giờ của nhân sự trực thuộc.\n"
                        . "3. Tổng số giờ làm thêm đảm bảo tuân thủ hạn mức pháp luật (không vượt quá 50% số giờ làm việc bình thường trong 01 ngày, không quá 40 giờ/tháng và 200 giờ/năm).",
                ],
            ],
            'is_default' => true,
            'is_active' => true,
        ];
    }
}
