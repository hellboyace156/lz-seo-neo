<?php
defined( 'ABSPATH' ) || exit;

// Analysis lexicon (data, not UI strings).
return array(
	'transitions' => array(
		'en' => array(
			'however', 'moreover', 'furthermore', 'therefore', 'consequently', 'besides', 'meanwhile', 'finally', 'first',
			'second', 'third', 'next', 'then', 'for example', 'for instance', 'in addition', 'as a result', 'because',
			'although', 'while', 'such as', 'in fact', 'in short', 'in conclusion', 'also', 'additionally', 'instead',
			'otherwise', 'similarly', 'likewise', 'overall', 'lastly', 'meanwhile', 'since', 'so that',
		),
		'vi' => array(
			'tuy nhiên', 'ngoài ra', 'vì vậy', 'do đó', 'bên cạnh đó', 'đầu tiên', 'cuối cùng', 'hơn nữa', 'ví dụ',
			'chẳng hạn', 'tuy vậy', 'mặc dù', 'bởi vì', 'vì thế', 'thứ nhất', 'thứ hai', 'thứ ba', 'sau đó', 'trước hết',
			'đồng thời', 'nói chung', 'tóm lại', 'cụ thể', 'thêm vào đó', 'trong khi', 'nhờ đó', 'nhờ vậy', 'dù vậy',
			'ngược lại', 'tương tự', 'đặc biệt', 'nếu vậy', 'do vậy',
		),
	),
	'fluff_openers' => array(
		'en' => array( 'in this article', 'in this post', 'in this guide', 'welcome to', 'have you ever', 'are you looking for', 'are you wondering', 'if you are looking', 'if you\'re looking', 'today we', 'today, we', 'this article', 'this post will', 'in today\'s' ),
		'vi' => array( 'trong bài viết này', 'trong bài này', 'chào mừng', 'bạn có bao giờ', 'bạn đang tìm', 'bạn có đang', 'nếu bạn đang tìm', 'hôm nay chúng tôi', 'bài viết này', 'trong thế giới' ),
	),
	'question_start_en' => '/^(what|how|why|when|where|which|who|whom|whose|can|could|does|do|did|is|are|was|were|should|will|would|may|might)\b/i',
	'question_vi'       => '/(?:là gì|như thế nào|thế nào|bao nhiêu|ở đâu|khi nào|tại sao|vì sao|có nên|mấy giờ|bao lâu|ra sao|làm sao|làm thế nào|có phải)|(?:có .{1,40} không)\s*\??$/u',
	'irregular_participles' => array( 'been', 'done', 'gone', 'seen', 'taken', 'given', 'made', 'known', 'shown', 'written', 'eaten', 'broken', 'chosen', 'built', 'bought', 'brought', 'caught', 'found', 'held', 'kept', 'left', 'paid', 'put', 'read', 'sold', 'sent', 'set', 'taught', 'thought', 'told', 'understood', 'won' ),
	// Question templates per profile. {brand} {location} placeholders are filled by QuestionBank.
	'question_templates' => array(
		'location' => array(
			'en' => array(
				'What are the opening hours of {brand} {location}?',
				'Where is {brand} {location} and is there parking?',
				'How do I contact {brand} {location}?',
				'How can I book or make an appointment with {brand} {location}?',
				'What is the price range at {brand} {location}?',
				'What services does {brand} {location} offer?',
				'Is {brand} {location} accessible and suitable for children?',
				'What payment methods does {brand} {location} accept?',
			),
			'vi' => array(
				'{brand} {location} mở cửa mấy giờ?',
				'{brand} {location} ở đâu và có chỗ đậu xe không?',
				'Làm sao để liên hệ {brand} {location}?',
				'Làm sao để đặt lịch hoặc đặt chỗ tại {brand} {location}?',
				'Giá tại {brand} {location} khoảng bao nhiêu?',
				'{brand} {location} cung cấp những dịch vụ nào?',
				'{brand} {location} có phù hợp cho trẻ em và người khuyết tật không?',
				'{brand} {location} chấp nhận hình thức thanh toán nào?',
			),
		),
		'location_food' => array(
			'en' => array(
				'How do I make a reservation at {brand} {location}?',
				'What is the dress code at {brand} {location}?',
				'Does {brand} {location} have private dining rooms?',
				'Does {brand} {location} offer vegetarian or halal options?',
				'What are the signature dishes at {brand}?',
			),
			'vi' => array(
				'Làm sao để đặt bàn tại {brand} {location}?',
				'Quy định trang phục tại {brand} {location} như thế nào?',
				'{brand} {location} có phòng riêng không?',
				'{brand} {location} có món chay hoặc halal không?',
				'Món đặc trưng của {brand} là gì?',
			),
		),
		'service' => array(
			'en' => array(
				'What does this service include?',
				'How much does it cost?',
				'How long does it take?',
				'Who is this service for?',
				'How do I get started with {brand}?',
				'What areas does {brand} serve?',
			),
			'vi' => array(
				'Dịch vụ này bao gồm những gì?',
				'Chi phí dịch vụ là bao nhiêu?',
				'Dịch vụ mất bao lâu?',
				'Dịch vụ này phù hợp với ai?',
				'Làm sao để bắt đầu sử dụng dịch vụ của {brand}?',
				'{brand} phục vụ ở những khu vực nào?',
			),
		),
		'product' => array(
			'en' => array( 'What is it made of?', 'What sizes or options are available?', 'What is the delivery and return policy?', 'How do I use or care for it?' ),
			'vi' => array( 'Sản phẩm làm từ chất liệu gì?', 'Có những kích cỡ hoặc lựa chọn nào?', 'Chính sách giao hàng và đổi trả như thế nào?', 'Cách sử dụng hoặc bảo quản ra sao?' ),
		),
		'menu_item' => array(
			'en' => array( 'What ingredients are in this dish?', 'What is the portion size?', 'Is this dish suitable for special diets?' ),
			'vi' => array( 'Món này gồm những nguyên liệu gì?', 'Khẩu phần của món này là bao nhiêu?', 'Món này có phù hợp chế độ ăn đặc biệt không?' ),
		),
		'article' => array(
			'en' => array(),
			'vi' => array(),
		),
	),
);
