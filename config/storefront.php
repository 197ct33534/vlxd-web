<?php

// Nhóm giá lấy từ QuotationController. Nội dung tư vấn vẫn dùng được khi hết báo giá.
return [
    'vat-lieu/cat-xay-dung' => [
        'title' => 'Cát xây dựng', 'group' => 'Cát', 'image' => 'sand',
        'intro' => 'Cát xây, cát xây tô và cát lấp có đơn giá riêng. Khi hỏi giá, hãy ghi đúng loại cát và số khối dự kiến cho từng đợt giao.',
        'tips' => [
            'Đối chiếu quy cách xe' => 'Nếu cần 4 khối, hãy so giá một xe 4 khối với bốn chuyến xe 1 khối cùng loại. Hỏi thêm phí từng chuyến trước khi quyết định.',
            'Chuẩn bị điểm đổ' => 'Chụp lối vào và chỗ tập kết. Nếu đặt nhiều loại cát, đánh dấu vị trí đổ riêng để tránh lẫn khi nhận hàng.',
        ],
    ],
    'vat-lieu/da-xay-dung' => [
        'title' => 'Đá xây dựng', 'group' => 'Đá', 'image' => 'stone',
        'intro' => 'Xem giá đá 1x2 và đá mi theo từng quy cách xe. Ghi rõ loại đá trong danh sách của đội thi công để cửa hàng đối chiếu khi báo giá.',
        'tips' => [
            'So sánh cùng dung tích' => 'Đơn giá theo xe là giá cho toàn bộ lượng đá ghi trên dòng đó. Muốn so đơn giá một khối, chia giá xe cho số khối trên xe.',
            'Chốt số chuyến' => 'Cho biết tổng khối lượng, đường xe vào và thời gian có người nhận. Nếu giao nhiều đợt, ghi riêng lượng đá của từng đợt.',
        ],
    ],
    'vat-lieu/dat-san-lap' => [
        'title' => 'Đất san lấp', 'group' => 'Đất', 'image' => 'excavator',
        'intro' => 'Tra giá đất theo xe và chuẩn bị thông tin mặt bằng trước khi đặt. Cửa hàng cần biết lượng đất dự kiến và lối vào điểm giao.',
        'tips' => [
            'Phân biệt thể tích và số xe' => 'Gửi số khối mà đội thi công đã xác nhận. Nếu chỉ có diện tích mặt bằng, hãy hỏi đội thi công về chiều cao cần bù và độ lún dự kiến trước khi chốt lượng đất.',
            'Hỏi rõ phần việc' => 'Khi nhận báo giá, kiểm tra riêng tiền đất, vận chuyển và chi phí san gạt nếu có. Thống nhất trước vị trí xe có thể đổ đất.',
        ],
    ],
    'vat-lieu/xi-mang' => [
        'title' => 'Xi măng', 'group' => 'Xi măng', 'image' => 'cement',
        'intro' => 'So sánh giá xi măng theo bao. Khi đặt Hà Tiên, Sao Mai hoặc dòng khác, gửi tên đầy đủ trên vỏ bao để cửa hàng xác nhận đúng sản phẩm.',
        'tips' => [
            'Kiểm tra đúng dòng' => 'Cùng một thương hiệu có thể có nhiều dòng xi măng. Đối chiếu tên, mã và khối lượng tịnh của bao với yêu cầu của đội thi công.',
            'Chia đợt nhận hàng' => 'Ghi số bao cần cho từng ngày và chuẩn bị nơi kê cao, khô ráo. Khi nhận, kiểm tra số lượng và tình trạng bao trước khi ký.',
        ],
    ],
    'vat-lieu/gach-xay-dung' => [
        'title' => 'Gạch xây dựng', 'group' => 'Gạch', 'image' => 'brick',
        'intro' => 'Xem đơn giá gạch ống, gạch đinh và các loại gạch đang có báo giá theo viên. Nếu cần mua bổ sung, gửi ảnh mẫu kèm kích thước viên cũ.',
        'tips' => [
            'Đặt theo viên' => 'Nhập số viên vào bảng dự toán. Ví dụ, với 500 viên, tiền gạch là đơn giá một viên nhân 500. Hỏi riêng chi phí bốc xếp nếu cần chuyển vào trong hẻm.',
            'Đối chiếu khi giao' => 'Kiểm tra loại gạch và số viên theo từng chuyến. Thống nhất cách kiểm đếm và xử lý viên vỡ với cửa hàng trước khi nhận.',
        ],
    ],
    'vat-lieu/sat-thep' => [
        'title' => 'Sắt thép xây dựng', 'group' => 'Sắt', 'image' => 'steel',
        'intro' => 'Tra giá sắt theo quy cách và đơn vị niêm yết. Khi hỏi giá theo bó, cuộn hoặc cây, gửi thêm khối lượng để đối chiếu với giá theo kg.',
        'tips' => [
            'Ghi rõ quy cách' => 'Chép đúng đường kính, mác thép và số lượng từ danh sách vật tư. Nếu chưa rõ ký hiệu, gửi ảnh danh sách qua Zalo để cửa hàng đối chiếu.',
            'Thống nhất cách tính tiền' => 'Kiểm tra báo giá theo kg hay theo cây, chiều dài mỗi cây và tổng khối lượng. Báo trước nếu đường vào có góc cua hẹp.',
        ],
    ],
    'bang-gia-vat-lieu-xay-dung' => [
        'title' => 'Bảng giá vật liệu xây dựng', 'image' => 'delivery',
        'intro' => 'Xem giá cát, đá, đất, xi măng, gạch và sắt theo đơn vị bán. Tải bảng Excel để so sánh từng dòng trước khi đặt hàng.',
        'tips' => [
            'Đọc đúng đơn vị' => 'Với dòng ghi Xe 4 khối, số lượng 1 tương ứng một chuyến 4 khối. Với dòng ghi Bao hoặc Viên, nhập số bao hoặc số viên cần mua.',
            'Tính chi phí giao hàng' => 'Tổng tiền vật liệu là tổng đơn giá nhân số lượng của từng dòng. Gửi địa chỉ và điều kiện đường vào để xác nhận thêm cước xe, bốc xếp và lịch giao.',
        ],
    ],
    'kinh-nghiem-xay-dung' => [
        'title' => 'Cách lập danh sách vật liệu để hỏi giá', 'image' => 'site',
        'intro' => 'Một yêu cầu rõ loại hàng, đơn vị, điểm giao và thời gian giúp bạn so sánh báo giá giữa các nhà cung cấp trên cùng cơ sở.',
        'tips' => [
            '1. Tách từng quy cách' => 'Ví dụ, ghi 2 xe cát xây loại 1 khối, 10 bao xi măng Hà Tiên và 500 viên gạch ống. Nếu mua thêm cát xây tô, ghi thành dòng riêng.',
            '2. Kiểm tra đường vào' => 'Ghi số nhà, tên đường, chiều rộng đoạn hẹp nhất và vị trí xe có thể dừng. Chụp ảnh lối vào nếu khó diễn tả bằng lời.',
            '3. So sánh tổng chi phí' => 'Yêu cầu tách tiền vật liệu, cước từng chuyến và phí bốc xếp. Hỏi thời hạn báo giá và ai sẽ nhận, kiểm đếm hàng tại công trình.',
        ],
    ],
    'gioi-thieu' => [
        'title' => 'Giới thiệu cửa hàng', 'image' => 'delivery',
        'intro' => 'Sáu Phụng cung cấp vật liệu xây dựng tại Thủ Đức, TP. Hồ Chí Minh. Bạn có thể tra đơn giá, gửi danh sách vật tư và hẹn giao tại công trình.',
        'tips' => [
            'Từ danh sách đến báo giá' => 'Chọn nhóm hàng để xem loại vật liệu và đơn vị bán. Nếu có sẵn danh sách viết tay của thợ, bạn có thể gửi ảnh qua Zalo để cửa hàng cùng đối chiếu.',
            'Nhận hàng theo tiến độ' => 'Cho biết đợt nào cần cát, đá hay gạch, số lượng và người nhận từng đợt. Cửa hàng sẽ xác nhận lịch và cước trước khi giao.',
        ],
    ],
    'lien-he' => [
        'title' => 'Liên hệ và chỉ đường', 'image' => 'site',
        'intro' => 'Tìm đường đến cửa hàng Sáu Phụng tại phường Bình Trưng, TP.HCM. Gọi điện hoặc nhắn Zalo để kiểm tra giá, số lượng và lịch giao vật liệu.',
        'tips' => [
            'Trước khi đến cửa hàng' => 'Mở bản đồ bên dưới để xem đường đi. Nếu cần xem một mẫu cụ thể, hãy gọi trước để cửa hàng kiểm tra hàng và hẹn thời gian.',
            'Khi cần giao tận nơi' => 'Gửi ghim vị trí công trình, số điện thoại người nhận và thời gian có thể nhận hàng. Nêu rõ nếu cần xe nhỏ hoặc phải chuyển hàng từ đầu hẻm.',
        ],
    ],
];
