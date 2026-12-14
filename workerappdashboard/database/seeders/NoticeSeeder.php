<?php

namespace Database\Seeders;

use App\Models\Notice;
use Illuminate\Database\Seeder;

class NoticeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $factoryIds = [33, 34]; // Dummy Company Ltd., BD Factory Ltd.
        $allDepartments = 'Production, Marketing, Sales, Admin, HR, Compliance, Security';

        $notices = [
            [
                'title' => 'বার্ষিক ছুটির তালিকা ২০২৭',
                'description' => 'সকল কর্মীকে জানানো যাচ্ছে যে, ২০২৭ সালের বার্ষিক ছুটির তালিকা প্রকাশ করা হয়েছে। বিস্তারিত তথ্যের জন্য মানবসম্পদ বিভাগে যোগাযোগ করুন অথবা নোটিশ বোর্ড দেখুন।',
                'author' => 'HR Department',
                'departments' => $allDepartments,
            ],
            [
                'title' => 'Salary Disbursement for October',
                'description' => 'Salary for the month of October will be disbursed on 7th November through bKash and bank transfer. Please make sure your account information is up to date with the Accounts section.',
                'author' => 'Accounts Department',
                'departments' => $allDepartments,
            ],
            [
                'title' => 'অগ্নি নির্বাপণ মহড়া',
                'description' => 'আগামী বৃহস্পতিবার সকাল ১০:০০টায় কারখানায় অগ্নি নির্বাপণ মহড়া অনুষ্ঠিত হবে। সকল কর্মীকে অ্যালার্ম শোনার সাথে সাথে নির্ধারিত জরুরি বহির্গমন পথ ব্যবহার করে অ্যাসেম্বলি পয়েন্টে উপস্থিত হওয়ার অনুরোধ করা হচ্ছে।',
                'author' => 'Compliance Department',
                'departments' => $allDepartments,
            ],
            [
                'title' => 'Mandatory PPE Usage on Production Floor',
                'description' => 'All workers on the production floor must wear helmets, gloves and safety shoes at all times. Supervisors will conduct random checks and non-compliance will be reported to management.',
                'author' => 'Safety Officer',
                'departments' => 'Production, Security',
            ],
            [
                'title' => 'ওভারটাইম সংক্রান্ত নির্দেশনা',
                'description' => 'উৎপাদন লক্ষ্যমাত্রা পূরণের জন্য আগামী দুই সপ্তাহ প্রয়োজন অনুযায়ী ওভারটাইম করা যাবে। ওভারটাইম অবশ্যই স্বেচ্ছায় এবং শ্রম আইন অনুযায়ী দৈনিক সর্বোচ্চ ২ ঘণ্টা হবে।',
                'author' => 'Production Manager',
                'departments' => 'Production',
            ],
            [
                'title' => 'Sales Team Monthly Meeting',
                'description' => 'The monthly sales review meeting will be held on Sunday at 3:00 PM in the conference room. Please bring your monthly reports and target achievement summaries.',
                'author' => 'Head of Sales',
                'departments' => 'Sales, Marketing',
            ],
            [
                'title' => 'বিনামূল্যে স্বাস্থ্য পরীক্ষা ক্যাম্প',
                'description' => 'কর্মীদের জন্য আগামী শনিবার কারখানার মেডিকেল সেন্টারে বিনামূল্যে স্বাস্থ্য পরীক্ষা ক্যাম্পের আয়োজন করা হয়েছে। রক্তচাপ, ডায়াবেটিস ও চোখ পরীক্ষার সুবিধা থাকবে।',
                'author' => 'Admin Department',
                'departments' => $allDepartments,
            ],
            [
                'title' => 'Workers\' Rights Awareness Training',
                'description' => 'A training session on workers\' rights, grievance handling and the anti-harassment policy will be conducted for all employees. Attendance is mandatory. Please check with your supervisor for your batch schedule.',
                'author' => 'Compliance Department',
                'departments' => $allDepartments,
            ],
            [
                'title' => 'নতুন আইডি কার্ড সংগ্রহ',
                'description' => 'যে সকল কর্মী নতুন আইডি কার্ডের জন্য আবেদন করেছেন, তারা আগামী রবিবার থেকে নিরাপত্তা বিভাগ থেকে কার্ড সংগ্রহ করতে পারবেন। পুরাতন কার্ড জমা দিতে হবে।',
                'author' => 'Security Department',
                'departments' => 'Security, Admin',
            ],
            [
                'title' => 'Office Timing Change During Winter',
                'description' => 'From 1st December, office hours will be 8:30 AM to 5:30 PM. Transport schedules will be updated accordingly. Please plan your commute based on the new timing.',
                'author' => 'Admin Department',
                'departments' => 'Admin, HR, Marketing, Sales',
            ],
        ];

        $total = count($notices);
        foreach ($factoryIds as $factoryId) {
            foreach ($notices as $index => $notice) {
                // Spread dates so the newest notice is last in the list
                $date = now()->subDays(($total - $index - 1) * 3);
                Notice::updateOrInsert(
                    ['title' => $notice['title'], 'factory_id' => $factoryId],
                    $notice + [
                        'date' => $date,
                        'imageUrl' => 'notice.jpg',
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]
                );
            }
        }
    }
}
