@php $contact = config('mail.from.address'); @endphp
<!DOCTYPE html>
<html lang="vi">
    <head>
        @include('partials.head', ['title' => 'Chính sách bảo mật'])
        <meta name="description" content="{{ config('app.name') }} thu thập dữ liệu gì, dùng vào việc gì và bạn có những quyền gì với dữ liệu của mình.">
        <link rel="canonical" href="{{ route('privacy') }}">
    </head>
    <body class="bg-white font-sans text-gray-900 antialiased">
        <x-public-header />

        <main class="mx-auto max-w-2xl space-y-6 px-4 py-10 leading-relaxed text-gray-700 [&_h2]:mt-8 [&_h2]:text-lg [&_h2]:font-semibold [&_h2]:text-gray-900 [&_li]:ml-5 [&_li]:list-disc">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Chính sách bảo mật</h1>
                <p class="mt-1 text-sm text-gray-500">Cập nhật ngày 28/12/2026</p>
            </div>

            <p>{{ config('app.name') }} là công cụ ghi chép cá nhân: tài sản, hụi, vàng, sửa chữa, ngày nhớ, sức khỏe, việc cần làm và góc học tập của con. Chúng tôi không giữ tiền, không tổ chức hụi và không bán dữ liệu của bạn.</p>

            <section>
                <h2>Dữ liệu chúng tôi lưu</h2>
                <ul>
                    <li><strong>Tài khoản:</strong> tên, email, mật khẩu (đã mã hóa một chiều, chúng tôi không đọc được).</li>
                    <li><strong>Sổ hụi:</strong> các dây, tay, kỳ, số tiền và ghi chú bạn tự nhập; với chủ hụi, thêm tên và số điện thoại hụi viên do bạn nhập.</li>
                    <li><strong>Sổ vàng:</strong> các món vàng, giá mua, giá bán, tiệm, ghi chú và ảnh bạn tự nhập. Ảnh được lưu riêng tư, chỉ tài khoản của bạn xem được, và bị xóa khi bạn xóa món vàng hoặc tài khoản.</li>
                    <li><strong>Sổ sửa chữa:</strong> các món đồ, lần sửa, số tiền, nơi sửa, ghi chú và ảnh hóa đơn bạn tự nhập. Ảnh được lưu riêng tư, chỉ tài khoản của bạn xem được, và bị xóa khi bạn xóa lần sửa, món đồ hoặc tài khoản.</li>
                    <li><strong>Sổ gia đình:</strong> các ngày nhớ (giỗ, sinh nhật, kỷ niệm) và sổ sức khỏe: tên, năm sinh của người thân, các lần khám, tiêm, xét nghiệm, chi phí, ghi chú và ảnh đơn thuốc, kết quả bạn tự nhập. Đây là thông tin nhạy cảm, quản trị viên không xem được sổ này. Ảnh được lưu riêng tư, chỉ tài khoản của bạn xem được, và bị xóa khi bạn xóa lần khám, người hoặc tài khoản.</li>
                    <li><strong>Sổ việc cần làm:</strong> tên việc, hạn, giờ, cách lặp lại, các bước nhỏ và ghi chú bạn tự nhập. Việc đã xong quá 90 ngày được tự động xóa; toàn bộ sổ bị xóa khi bạn xóa tài khoản. Nếu bạn bật, email lúc 07:00 sẽ liệt kê các việc quá hạn và việc hôm nay.</li>
                    <li><strong>Góc của con:</strong> tên gọi ở nhà, lớp, hình đại diện chọn sẵn, kết quả luyện tập, thời khóa biểu, bài tập, ảnh đề và ảnh bài làm bạn hoặc con chụp, đề bạn nhập và kết quả làm đề, nhận xét của cô bạn ghi lại, tên sách con đọc, tranh con vẽ trong app, thú nuôi ảo, sao, phần thưởng và số phút chơi mỗi ngày. Hồ sơ do bố mẹ tạo; chúng tôi không hỏi họ tên đầy đủ, ngày sinh, trường học hay ảnh của trẻ. Trang của con không có quảng cáo, thống kê truy cập hay liên kết ra ngoài. Quản trị viên không xem được phần này. Dữ liệu bị xóa khi bạn xóa hồ sơ của con hoặc tài khoản.</li>
                    <li><strong>Tổng tài sản:</strong> số tổng từng tháng, tính từ các sổ trên.</li>
                    <li><strong>Cài đặt:</strong> số ngày nhắc hạn, mã PIN khóa màn hình (đã mã hóa).</li>
                </ul>
            </section>

            <section>
                <h2>Dùng vào việc gì</h2>
                <ul>
                    <li>Hiển thị sổ hụi và tính tiền cho chính bạn.</li>
                    <li>Gửi email nhắc hạn và email đặt lại mật khẩu.</li>
                </ul>
                <p class="mt-2">Mỗi tài khoản chỉ xem được dữ liệu của chính mình. Chúng tôi không dùng dữ liệu trong sổ của bạn cho quảng cáo.</p>
                <p class="mt-2"><strong>Quản trị viên</strong> của {{ config('app.name') }} có thể xem tài khoản và sổ hụi của bạn để hỗ trợ khi bạn báo lỗi, xử lý tài khoản vi phạm và vận hành trang web. Quản trị viên chỉ xem, không sửa sổ hụi của bạn, và không biết mật khẩu hay mã PIN của bạn. Mọi lần xem đều được ghi lại.</p>
            </section>

            <section>
                <h2>Thống kê truy cập</h2>
                <p>Chúng tôi dùng Google Analytics để biết trang nào được xem nhiều và có bao nhiêu người đăng ký. Cookie thống kê <strong>chỉ được đặt khi bạn bấm "Đồng ý"</strong>; nếu bạn từ chối, Google chỉ nhận tín hiệu ẩn danh, không có cookie. Chúng tôi không bật quảng cáo hay cá nhân hóa quảng cáo. Muốn đổi lựa chọn, hãy xóa dữ liệu trang web trong trình duyệt.</p>
            </section>

            <section>
                <h2>Lưu trữ và sao lưu</h2>
                <p>Dữ liệu lưu trên máy chủ, truyền qua kết nối mã hóa (HTTPS). Tài khoản hụi viên có thể tự tải bản sao lưu trong phần Cài đặt.</p>
            </section>

            <section>
                <h2>Quyền của bạn</h2>
                <ul>
                    <li>Xem, sửa mọi dữ liệu bạn đã nhập ngay trong ứng dụng.</li>
                    <li>Xóa tài khoản trong <em>Cài đặt → Tài khoản và mật khẩu</em>: toàn bộ dữ liệu của bạn bị xóa và không khôi phục được.</li>
                    <li>Hỏi đáp về dữ liệu cá nhân: gửi email tới <a href="mailto:{{ $contact }}" class="text-emerald-700 underline">{{ $contact }}</a>.</li>
                </ul>
            </section>
        </main>

        <footer class="px-4 py-6 text-center text-xs text-gray-400">© {{ date('Y') }} {{ config('app.name') }}</footer>
        <x-cookie-consent />
    </body>
</html>
