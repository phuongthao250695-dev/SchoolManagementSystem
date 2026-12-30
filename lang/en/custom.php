<?php

return [
	'class_school_year_active' => 'This class cannot be deleted because its school year has not ended yet.',
	'email_registered' => 'This email address is already registered.',
	'error_processing' => 'An error occurred while processing your request. Please try again.',
	'homeroom_teacher_assigned' => 'This teacher has already been assigned as a homeroom teacher.',
	'homeroom_teacher_position' => 'Homeroom teacher of class :class_code (:school_year)',
	'homeroom_teacher_invalid' => 'The selected homeroom teacher is invalid.',
	'homeroom_class_not_assigned' => 'You are not currently the homeroom teacher of any class.',
	'semester_date_range' => 'End date must be on or after start date.',
	// Type của student_status_histories (popup Add Student Status ở students/edit)
	'student_status_type' => [
	    'temporarily_absent' => 'Temporarily Absent',
	    'suspended' => 'Suspended',
	    'withdrawn' => 'Withdrawn',
	    'transferred' => 'Transferred',
	    'graduated' => 'Graduated',
	],
	'subject_code_exists' => 'This subject code already exists.',
	'user_inactive_confirm_title' => 'Inactive User',
	'user_inactive_confirm_message' => 'Are you sure you want to inactive this user?',
	'user_inactive_self' => 'You cannot inactive your own account.',
	'user_inactive_homeroom' => 'This teacher is currently the homeroom teacher of class :class_name (:class_code).',
	'user_inactive_teaching' => 'This teacher is currently assigned to teach.',
	'user_inactive_success' => 'User inactivated successfully.',
	'user_inactive_work_history_description' => 'User was unactived',
	'score_type' => [
	    'regular' => 'Regular',
	    'fifteen_minute' => 'Fifteen Minute',
	    'midterm' => 'Midterm',
	    'final' => 'Final',
	],
	'positions' => [
	    // School Leadership
	    'principal' => 'Principal',
	    'vice_principal' => 'Vice Principal',
	    'academic_director' => 'Academic Director',

	    // Teachers
	    'teacher' => 'Teacher',
	    'homeroom_teacher' => 'Homeroom Teacher',
	    'subject_teacher' => 'Subject Teacher',
	    'math_teacher' => 'Mathematics Teacher',
	    'literature_teacher' => 'Literature Teacher',
	    'english_teacher' => 'English Teacher',
	    'physics_teacher' => 'Physics Teacher',
	    'chemistry_teacher' => 'Chemistry Teacher',
	    'biology_teacher' => 'Biology Teacher',
	    'history_teacher' => 'History Teacher',
	    'geography_teacher' => 'Geography Teacher',
	    'informatics_teacher' => 'Computer Science Teacher',
	    'physical_education_teacher' => 'Physical Education Teacher',
	    'music_teacher' => 'Music Teacher',
	    'art_teacher' => 'Art Teacher',

	    // Academic & Student Affairs
	    // 'head_of_department' => 'Head of Department',
	    // 'academic_coordinator' => 'Academic Coordinator',
	    // 'student_affairs_officer' => 'Student Affairs Officer',
	    // 'school_counselor' => 'School Counselor',
	    // 'discipline_officer' => 'Discipline Officer',

	    // Administrative Staff
	    'administrative_officer' => 'Administrative Officer',
	    'secretary' => 'School Secretary',
	    'accountant' => 'Accountant',
	    'human_resources_officer' => 'Human Resources Officer',
	    'admissions_officer' => 'Admissions Officer',

	    // // Support Staff
	    // 'librarian' => 'Librarian',
	    // 'it_support' => 'IT Support Specialist',
	    // 'school_nurse' => 'School Nurse',
	    // 'security_guard' => 'Security Guard',
	    // 'maintenance_staff' => 'Maintenance Staff',
	    // 'cleaning_staff' => 'Cleaning Staff',
	    // 'cook' => 'School Cook',
	    // 'canteen_staff' => 'Canteen Staff',
	],
];
