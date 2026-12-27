<?php

return [
	'encrypt_user_password' => env('ENCRYPT_USER_PASSOWD'),

	// Hệ số của từng loại điểm, dùng để tính student_scores.total_score (điểm trung bình môn)
	'score_coefficients' => [
		'regular' => 1,
		'fifteen_minute' => 1,
		'midterm' => 2,
		'final' => 3,
	],
];