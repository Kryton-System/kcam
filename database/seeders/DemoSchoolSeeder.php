<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Exams\Actions\GradeMarks;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\School;
use App\Models\User;
use App\Support\Enums\UserRole;
use App\Support\Tenancy\CurrentSchool;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * A full year of realistic, fictional data for one Bangladeshi kindergarten, for customer demos.
 *
 * Every name, number and address is generated. Runs only in local and testing, or when
 * KCAM_DEMO_SEED=true is set on purpose for a demo install. Results are repeatable (fixed random seed).
 */
class DemoSchoolSeeder extends Seeder
{
    private const STUDENTS_PER_SECTION = 16;

    private const PASSWORD = 'password';

    private int $schoolId;

    private int $yearId;

    private CarbonImmutable $today;

    /** @var array<string, int> */
    private array $userIds = [];

    /** @var list<array{id: int, name: string, order: int, tuition: int, sections: list<int>, subjects: list<array{id: int, full: int, pass: int}>}> */
    private array $classes = [];

    /** @var list<array{enrollment: int, student: int, class: int, section: int, name: string}> */
    private array $enrollments = [];

    /** @var array<string, int> */
    private array $feeHeads = [];

    private int $receiptNo = 0;

    /** @var list<int> Staff ids of the teaching staff, used for the class routine. */
    private array $teacherIds = [];

    public function run(): void
    {
        if (! app()->environment('local', 'testing') && ! config('kcam.demo_seed')) {
            logger()->warning('DemoSchoolSeeder skipped: it only runs in local and testing, or with KCAM_DEMO_SEED=true.');

            return;
        }

        mt_srand(20260101);
        $this->today = CarbonImmutable::today();

        CurrentSchool::runAsPlatform(function (): void {
            DB::transaction(function (): void {
                $this->seedSchool();
                $this->seedUsers();
                $this->seedClassesAndSubjects();
                $this->seedStaff();
                $this->seedFeeStructure();
                $this->seedStudents();
                $this->seedAttendance();
                $this->seedInvoicesAndPayments();
                $this->seedExams();
                $this->seedNotices();
                $this->seedExpenses();
                $this->seedInventory();
                $this->seedTransport();
                $this->seedCertificates();
            });
        });
    }

    private function seedSchool(): void
    {
        $school = School::create([
            'name' => 'Green Valley Kindergarten',
            'name_bn' => 'সবুজ কুঁড়ি কিন্ডারগার্টেন',
            'eiin' => '134520',
            'phone' => '01711000000',
            'email' => 'info@greenvalley.example',
            'address' => 'House 12, Road 5, Dhanmondi, Dhaka-1205',
            'address_bn' => 'বাড়ি ১২, রোড ৫, ধানমন্ডি, ঢাকা-১২০৫',
            'plan_id' => 'standard',
            'status' => 'active',
            'settings' => ['currency' => 'BDT', 'sms_enabled' => true, 'timezone' => 'Asia/Dhaka'],
            'principal_name' => 'Mohammad Azharul Islam',
        ]);
        $this->schoolId = $school->id;

        // Fictional emblem and head teacher signature so printed documents look complete in the demo.
        $assets = database_path('seeders/assets');
        $logo = "schools/{$school->id}/logo/demo-logo.svg";
        $signature = "schools/{$school->id}/signature/demo-signature.svg";
        Storage::disk('local')->put($logo, (string) file_get_contents($assets.'/demo-logo.svg'));
        Storage::disk('local')->put($signature, (string) file_get_contents($assets.'/demo-signature.svg'));
        $school->forceFill(['logo' => $logo, 'principal_signature' => $signature])->save();

        $this->yearId = AcademicYear::create([
            'school_id' => $this->schoolId,
            'name' => (string) $this->today->year,
            'starts_on' => $this->today->startOfYear()->toDateString(),
            'ends_on' => $this->today->endOfYear()->toDateString(),
            'is_current' => true,
        ])->id;
    }

    private function seedUsers(): void
    {
        $accounts = [
            'owner' => [UserRole::Owner, 'Mohammad Azharul Islam', 'owner@kcam.test', '01711111111'],
            'teacher' => [UserRole::Teacher, 'Nasrin Akhter', 'teacher@kcam.test', '01722222222'],
            'teacher2' => [UserRole::Teacher, 'Shahidul Alam', 'shahidul@kcam.test', '01822334455'],
            'teacher3' => [UserRole::Teacher, 'Rokeya Sultana', 'rokeya@kcam.test', '01922446688'],
            'accountant' => [UserRole::Accountant, 'Kamal Hossain', 'accountant@kcam.test', '01733333333'],
            'parent' => [UserRole::Parent, 'Abdur Rahim', 'parent@kcam.test', '01744444444'],
        ];

        foreach ($accounts as $key => [$role, $name, $email, $mobile]) {
            $user = (new User)->forceFill([
                'school_id' => $this->schoolId,
                'name' => $name,
                'email' => $email,
                'mobile' => $mobile,
                'role' => $role,
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => now(),
                'is_active' => true,
                'last_login_at' => now()->subHours(mt_rand(1, 72)),
            ]);
            $user->save();
            $user->assignRole($role->value);
            $this->userIds[$key] = $user->id;
        }
    }

    private function seedClassesAndSubjects(): void
    {
        $classes = [
            ['Play', 'প্লে', 0, 120000],
            ['Nursery', 'নার্সারি', 0, 130000],
            ['KG', 'কেজি', 0, 140000],
            ['Class 1', '১ম শ্রেণি', 1, 160000],
            ['Class 2', '২য় শ্রেণি', 2, 170000],
            ['Class 3', '৩য় শ্রেণি', 3, 180000],
            ['Class 4', '৪র্থ শ্রেণি', 4, 190000],
            ['Class 5', '৫ম শ্রেণি', 5, 200000],
        ];

        $prePrimary = [['Bangla', 'বাংলা', 50], ['English', 'ইংরেজি', 50], ['Mathematics', 'গণিত', 50], ['Drawing', 'অঙ্কন', 50], ['Rhymes', 'ছড়া', 50]];
        $primary = [['Bangla', 'বাংলা', 100], ['English', 'ইংরেজি', 100], ['Mathematics', 'গণিত', 100], ['Religion and Moral Education', 'ধর্ম ও নৈতিক শিক্ষা', 100]];
        $upper = [['Primary Science', 'প্রাথমিক বিজ্ঞান', 100], ['Bangladesh and Global Studies', 'বাংলাদেশ ও বিশ্বপরিচয়', 100]];

        foreach ($classes as $order => [$name, $nameBn, $numeric, $tuition]) {
            $classId = $this->insert('classes', [
                'name' => $name, 'name_bn' => $nameBn, 'numeric_name' => $numeric, 'order' => $order + 1,
            ]);

            $sections = [];
            foreach ([['A', 'ক'], ['B', 'খ']] as [$section, $sectionBn]) {
                $sections[] = $this->insert('sections', ['class_id' => $classId, 'name' => $section, 'name_bn' => $sectionBn]);
            }

            $list = $numeric === 0 ? $prePrimary : ($numeric >= 3 ? [...$primary, ...$upper] : $primary);
            $subjects = [];
            foreach ($list as $i => [$subject, $subjectBn, $full]) {
                $subjects[] = [
                    'id' => $this->insert('subjects', [
                        'class_id' => $classId, 'name' => $subject, 'name_bn' => $subjectBn,
                        'code' => sprintf('%s-%d%02d', strtoupper(substr($subject, 0, 3)), max($numeric, 0), $i + 1),
                        'full_marks' => $full, 'pass_marks' => (int) round($full * 0.33), 'is_optional' => false,
                    ]),
                    'full' => $full,
                    'pass' => (int) round($full * 0.33),
                ];
            }

            $this->classes[] = ['id' => $classId, 'name' => $name, 'order' => $order, 'tuition' => $tuition, 'sections' => $sections, 'subjects' => $subjects];
        }
    }

    private function seedStaff(): void
    {
        $staff = [
            ['Mohammad Azharul Islam', 'মোহাম্মদ আজহারুল ইসলাম', 'Head Teacher', '01711111111', '2018-01-01', 4500000, 'owner'],
            ['Nasrin Akhter', 'নাসরিন আক্তার', 'Senior Assistant Teacher', '01722222222', '2019-01-10', 2200000, 'teacher'],
            ['Shahidul Alam', 'শহিদুল আলম', 'Assistant Teacher', '01822334455', '2020-02-01', 1800000, 'teacher2'],
            ['Rokeya Sultana', 'রোকেয়া সুলতানা', 'Assistant Teacher', '01922446688', '2021-01-05', 1800000, 'teacher3'],
            ['Kamal Hossain', 'কামাল হোসেন', 'Accounts Officer', '01733333333', '2019-03-01', 2000000, 'accountant'],
            ['Farhana Yasmin', 'ফারহানা ইয়াসমিন', 'Assistant Teacher', '01556677889', '2022-01-02', 1600000, null],
            ['Sabina Begum', 'সাবিনা বেগম', 'Pre-primary Teacher', '01677889900', '2022-07-01', 1500000, null],
            ['Mizanur Rahman', 'মিজানুর রহমান', 'Computer Teacher', '01788990011', '2023-01-15', 1600000, null],
            ['Jesmin Ara', 'জেসমিন আরা', 'Art and Music Teacher', '01899001122', '2023-03-01', 1400000, null],
            ['Abul Kalam', 'আবুল কালাম', 'Office Assistant', '01911223344', '2020-06-01', 1100000, null],
            ['Rahima Khatun', 'রহিমা খাতুন', 'Ayah', '01312345678', '2021-02-01', 900000, null],
            ['Jalal Uddin', 'জালাল উদ্দিন', 'Security Guard', '01412345679', '2019-09-01', 950000, null],
        ];

        foreach ($staff as [$name, $nameBn, $designation, $phone, $joined, $salary, $userKey]) {
            $staffId = $this->insert('staff', [
                'user_id' => $userKey ? $this->userIds[$userKey] : null,
                'name' => $name, 'name_bn' => $nameBn, 'designation' => $designation, 'phone' => $phone,
                'joined_on' => $joined, 'salary_basic' => $salary, 'status' => 'active',
            ]);

            if (str_contains($designation, 'Teacher')) {
                $this->teacherIds[] = $staffId;
            }

            for ($month = 1; $month <= $this->today->month; $month++) {
                $isCurrent = $month === $this->today->month;
                $advance = mt_rand(1, 12) === 1 ? 200000 : 0;
                $paidAt = CarbonImmutable::create($this->today->year, $month, 1)->endOfMonth()->setTime(15, 0);
                $this->insert('payslips', [
                    'staff_id' => $staffId, 'month' => sprintf('%d-%02d', $this->today->year, $month),
                    'basic' => $salary, 'deductions' => 0, 'advances' => $advance, 'net' => $salary - $advance,
                    'status' => $isCurrent ? 'pending' : 'paid',
                    'paid_at' => $isCurrent ? null : $paidAt, 'paid_by' => $isCurrent ? null : $this->userIds['owner'],
                    'notes' => $advance > 0 ? 'Salary advance adjusted' : null,
                ], $isCurrent ? $this->today->setTime(9, 0) : $paidAt);
            }
        }
    }

    private function seedFeeStructure(): void
    {
        $heads = [
            'tuition' => ['Monthly Tuition', 'মাসিক বেতন', 'monthly'],
            'session' => ['Session Fee', 'সেশন ফি', 'yearly'],
            'exam' => ['Exam Fee', 'পরীক্ষার ফি', 'one_time'],
            'admission' => ['Admission Fee', 'ভর্তি ফি', 'one_time'],
        ];
        foreach ($heads as $key => [$name, $nameBn, $type]) {
            $this->feeHeads[$key] = $this->insert('fee_heads', ['name' => $name, 'name_bn' => $nameBn, 'type' => $type, 'is_active' => true]);
        }

        foreach ($this->classes as $class) {
            foreach (['tuition' => $class['tuition'], 'session' => 300000 + $class['order'] * 25000, 'exam' => 50000] as $head => $amount) {
                $this->insert('fee_structures', [
                    'academic_year_id' => $this->yearId, 'class_id' => $class['id'], 'fee_head_id' => $this->feeHeads[$head], 'amount' => $amount,
                ]);
            }
        }
    }

    private function seedStudents(): void
    {
        $boys = [['Arafat', 'আরাফাত'], ['Tanjim', 'তানজিম'], ['Mahir', 'মাহির'], ['Rafsan', 'রাফসান'], ['Ayaan', 'আয়ান'], ['Sadman', 'সাদমান'], ['Nafis', 'নাফিস'], ['Rayhan', 'রায়হান'], ['Tahmid', 'তাহমিদ'], ['Fahim', 'ফাহিম'], ['Ishraq', 'ইশরাক'], ['Zarif', 'জারিফ'], ['Arian', 'আরিয়ান'], ['Saad', 'সাদ'], ['Labib', 'লাবিব'], ['Shafin', 'শাফিন'], ['Rohan', 'রোহান'], ['Anik', 'অনিক'], ['Joy', 'জয়'], ['Pranto', 'প্রান্ত']];
        $girls = [['Fatima', 'ফাতিমা'], ['Sumaiya', 'সুমাইয়া'], ['Nusrat', 'নুসরাত'], ['Tasnim', 'তাসনিম'], ['Anika', 'আনিকা'], ['Raisa', 'রাইসা'], ['Maliha', 'মালিহা'], ['Samiha', 'সামিহা'], ['Nabila', 'নাবিলা'], ['Ayesha', 'আয়েশা'], ['Mehrin', 'মেহরিন'], ['Zara', 'জারা'], ['Lamia', 'লামিয়া'], ['Tahsin', 'তাহসিন'], ['Faiza', 'ফাইজা'], ['Orpa', 'অর্পা'], ['Prioti', 'প্রীতি'], ['Mim', 'মিম'], ['Riya', 'রিয়া'], ['Adiba', 'আদিবা']];
        $surnames = [['Rahman', 'রহমান'], ['Ahmed', 'আহমেদ'], ['Hossain', 'হোসেন'], ['Islam', 'ইসলাম'], ['Chowdhury', 'চৌধুরী'], ['Karim', 'করিম'], ['Uddin', 'উদ্দিন'], ['Sarker', 'সরকার'], ['Haque', 'হক'], ['Mahmud', 'মাহমুদ'], ['Talukder', 'তালুকদার'], ['Akter', 'আক্তার']];
        $hinduSurnames = [['Das', 'দাস'], ['Saha', 'সাহা'], ['Roy', 'রায়'], ['Ghosh', 'ঘোষ']];
        $fathers = [['Abdul Karim', 'আব্দুল করিম'], ['Mizanur Rahman', 'মিজানুর রহমান'], ['Habibur Rahman', 'হাবিবুর রহমান'], ['Shafiqul Islam', 'শফিকুল ইসলাম'], ['Anwar Hossain', 'আনোয়ার হোসেন'], ['Jahangir Alam', 'জাহাঙ্গীর আলম'], ['Mostafizur Rahman', 'মোস্তাফিজুর রহমান'], ['Rafiqul Islam', 'রফিকুল ইসলাম'], ['Nazmul Haque', 'নাজমুল হক'], ['Kamrul Hasan', 'কামরুল হাসান'], ['Sohel Rana', 'সোহেল রানা'], ['Tariqul Islam', 'তারিকুল ইসলাম']];
        $areas = ['Dhanmondi', 'Mohammadpur', 'Jigatola', 'Kalabagan', 'Lalmatia', 'Shankar', 'Rayer Bazar', 'Hazaribagh', 'Zigatola', 'Green Road'];
        $bloods = ['A+', 'B+', 'B+', 'O+', 'O+', 'AB+', 'A-', 'O-'];

        $code = 0;
        $usedMobiles = ['01744444444' => true];

        foreach ($this->classes as $class) {
            $birthYear = $this->today->year - 3 - $class['order'];
            foreach ($class['sections'] as $sectionId) {
                for ($roll = 1; $roll <= self::STUDENTS_PER_SECTION; $roll++) {
                    $code++;
                    $isGirl = mt_rand(0, 1) === 1;
                    $isHindu = mt_rand(1, 10) === 1;
                    [$first, $firstBn] = $isGirl ? $girls[array_rand($girls)] : $boys[array_rand($boys)];
                    [$last, $lastBn] = $isHindu ? $hinduSurnames[array_rand($hinduSurnames)] : $surnames[array_rand($surnames)];
                    [$father, $fatherBn] = $fathers[array_rand($fathers)];

                    // The first two students are siblings of the demo parent login.
                    $isDemoChild = $code <= 2 || ($class['order'] === 3 && $roll === 1 && $sectionId === $class['sections'][0]);
                    if ($isDemoChild) {
                        $father = 'Abdur Rahim';
                        $fatherBn = 'আব্দুর রহিম';
                        $last = 'Rahim';
                        $lastBn = 'রহিম';
                        $isHindu = false;
                    }

                    $studentId = $this->insert('students', [
                        'student_code' => sprintf('GVK-%d-%04d', $this->today->year, $code),
                        'name' => "{$first} {$last}",
                        'name_bn' => "{$firstBn} {$lastBn}",
                        'dob' => CarbonImmutable::create($birthYear, mt_rand(1, 12), mt_rand(1, 28))->toDateString(),
                        'gender' => $isGirl ? 'female' : 'male',
                        'birth_reg_no' => $birthYear.'2692'.str_pad((string) mt_rand(0, 999999999), 9, '0', STR_PAD_LEFT),
                        'blood_group' => $bloods[array_rand($bloods)],
                        'religion' => $isHindu ? 'hinduism' : 'islam',
                        'address' => sprintf('House %d, Road %d, %s, Dhaka', mt_rand(1, 120), mt_rand(1, 27), $areas[array_rand($areas)]),
                        'status' => 'active',
                    ]);

                    $mobile = $isDemoChild ? '01744444444' : $this->uniqueMobile($usedMobiles);
                    $this->insert('guardians', [
                        'student_id' => $studentId, 'name' => $father, 'name_bn' => $fatherBn, 'relation' => 'father',
                        'mobile' => $mobile, 'is_primary' => true,
                    ]);

                    $enrollmentId = $this->insert('enrollments', [
                        'student_id' => $studentId, 'academic_year_id' => $this->yearId, 'class_id' => $class['id'],
                        'section_id' => $sectionId, 'roll_no' => $roll, 'status' => 'active',
                    ]);

                    $this->enrollments[] = ['enrollment' => $enrollmentId, 'student' => $studentId, 'class' => $class['order'], 'section' => $sectionId, 'name' => "{$first} {$last}"];
                }
            }
        }
    }

    private function seedAttendance(): void
    {
        $teachers = [$this->userIds['teacher'], $this->userIds['teacher2'], $this->userIds['teacher3']];
        $rows = [];
        $day = $this->today;
        $schoolDays = 0;

        // Bangladesh weekend is Friday and Saturday.
        while ($schoolDays < 30) {
            if (! in_array($day->dayOfWeek, [CarbonImmutable::FRIDAY, CarbonImmutable::SATURDAY], true)) {
                $schoolDays++;
                foreach ($this->enrollments as $e) {
                    $roll = mt_rand(1, 100);
                    $rows[] = $this->row([
                        'enrollment_id' => $e['enrollment'], 'date' => $day->toDateString(),
                        'status' => $roll <= 88 ? 'present' : ($roll <= 94 ? 'absent' : ($roll <= 98 ? 'late' : 'excused')),
                        'marked_by' => $teachers[$e['class'] % 3],
                    ]);
                }
            }
            $day = $day->subDay();
        }

        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table('attendance_records')->insert($chunk);
        }
    }

    private function seedInvoicesAndPayments(): void
    {
        $methods = ['cash', 'cash', 'cash', 'bkash', 'bkash', 'nagad', 'rocket', 'bank_transfer'];
        $collectors = [$this->userIds['accountant'], $this->userIds['accountant'], $this->userIds['owner']];

        foreach ($this->enrollments as $e) {
            $class = $this->classes[$e['class']];
            $reliability = mt_rand(1, 100);

            for ($month = 1; $month <= $this->today->month; $month++) {
                $start = CarbonImmutable::create($this->today->year, $month, 1);
                $items = ['tuition' => $class['tuition']];
                if ($month === 1) {
                    $items['session'] = 300000 + $class['order'] * 25000;
                }
                if (in_array($month, [4, 7, 11], true)) {
                    $items['exam'] = 50000;
                }
                $total = array_sum($items);

                $monthsBack = $this->today->month - $month;
                $paid = match (true) {
                    $monthsBack === 0 => $reliability <= 45 ? $total : ($reliability <= 55 ? intdiv($total, 2) : 0),
                    $monthsBack === 1 => $reliability <= 80 ? $total : ($reliability <= 88 ? intdiv($total, 2) : 0),
                    default => $reliability <= 94 ? $total : ($reliability <= 97 ? intdiv($total, 2) : 0),
                };

                $invoiceId = $this->insert('invoices', [
                    'student_id' => $e['student'], 'academic_year_id' => $this->yearId, 'month' => $start->format('Y-m'),
                    'total' => $total, 'paid' => $paid, 'due' => $total - $paid,
                    'status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                    'due_date' => $start->addDays(9)->toDateString(),
                ], $start);

                foreach ($items as $head => $amount) {
                    $this->insert('invoice_items', ['invoice_id' => $invoiceId, 'fee_head_id' => $this->feeHeads[$head], 'amount' => $amount], $start);
                }

                if ($paid > 0) {
                    $paidAt = $start->addDays(mt_rand(0, min(20, $monthsBack === 0 ? max($this->today->day - 1, 0) : 20)))->setTime(mt_rand(9, 15), mt_rand(0, 59));
                    $method = $methods[array_rand($methods)];
                    $paymentId = $this->insert('payments', [
                        'invoice_id' => $invoiceId, 'method' => $method, 'amount' => $paid,
                        'gateway_txn_id' => $method === 'cash' ? null : strtoupper(substr($method, 0, 2)).$paidAt->format('ymd').str_pad((string) $invoiceId, 6, '0', STR_PAD_LEFT),
                        'status' => 'completed', 'paid_at' => $paidAt, 'collected_by' => $collectors[array_rand($collectors)],
                        'notes' => $paid < $total ? 'Part payment, balance next week' : null,
                    ], $paidAt);
                    $this->receiptNo++;
                    $this->insert('receipts', ['payment_id' => $paymentId, 'serial_no' => sprintf('REC-%d-%05d', $this->today->year, $this->receiptNo)], $paidAt);
                }
            }
        }

        DB::table('receipt_sequences')->insert(['school_id' => $this->schoolId, 'year' => $this->today->year, 'next_no' => $this->receiptNo + 1]);
    }

    private function seedExams(): void
    {
        $year = $this->today->year;
        $exams = [
            ['First Term Examination', 'প্রথম সাময়িক পরীক্ষা', "{$year}-04-12", "{$year}-04-20", true],
            ['Half Yearly Examination', 'অর্ধবার্ষিক পরীক্ষা', "{$year}-07-05", "{$year}-07-15", true],
            ['Annual Examination', 'বার্ষিক পরীক্ষা', "{$year}-11-20", "{$year}-11-30", false],
        ];
        $grader = new GradeMarks;
        $ability = [];

        foreach ($exams as [$name, $nameBn, $starts, $ends, $published]) {
            $examId = $this->insert('exams', [
                'academic_year_id' => $this->yearId, 'name' => $name, 'name_bn' => $nameBn,
                'starts_on' => $starts, 'ends_on' => $ends, 'published_at' => $published ? CarbonImmutable::parse($ends)->addDays(10) : null,
            ]);

            $rows = [];
            foreach ($this->enrollments as $e) {
                $ability[$e['enrollment']] ??= mt_rand(45, 95);
                foreach ($this->classes[$e['class']]['subjects'] as $subject) {
                    $percent = max(15, min(100, $ability[$e['enrollment']] + mt_rand(-15, 12)));
                    $marks = round($subject['full'] * $percent / 100);
                    [$grade, $gp] = $grader->for((float) $marks, $subject['full'], $subject['pass']);
                    $rows[] = $this->row(['exam_id' => $examId, 'enrollment_id' => $e['enrollment'], 'subject_id' => $subject['id'], 'marks' => $marks, 'grade' => $grade, 'gp' => $gp]);
                }
            }
            foreach (array_chunk($rows, 1000) as $chunk) {
                DB::table('marks')->insert($chunk);
            }

            $this->seedExamSchedule($examId, CarbonImmutable::parse($starts));
        }

        $this->seedClassRoutines();
    }

    /**
     * One paper a day per class from the first exam day, skipping Fridays.
     */
    private function seedExamSchedule(int $examId, CarbonImmutable $firstDay): void
    {
        $rows = [];
        foreach ($this->classes as $class) {
            $day = $firstDay;
            foreach ($class['subjects'] as $subject) {
                while ($day->isFriday()) {
                    $day = $day->addDay();
                }
                $rows[] = $this->row([
                    'exam_id' => $examId, 'class_id' => $class['id'], 'subject_id' => $subject['id'],
                    'exam_date' => $day->toDateString(), 'starts_at' => $class['order'] < 3 ? '09:30' : '10:00',
                    'ends_at' => $class['order'] < 3 ? '11:00' : '13:00', 'room' => (string) (101 + $class['order']),
                ]);
                $day = $day->addDay();
            }
        }
        DB::table('exam_schedules')->insert($rows);
    }

    /**
     * Six periods a day, Saturday to Thursday, with a teacher who is free in that period.
     */
    private function seedClassRoutines(): void
    {
        $times = [['08:00', '08:40'], ['08:40', '09:20'], ['09:20', '10:00'], ['10:20', '11:00'], ['11:00', '11:40'], ['11:40', '12:20']];
        $busy = [];
        $rows = [];

        foreach ($this->classes as $class) {
            foreach ($class['sections'] as $s => $sectionId) {
                foreach (range(0, 5) as $day) {
                    foreach ($times as $p => [$start, $end]) {
                        $subject = $class['subjects'][($day + $p + $s) % count($class['subjects'])];
                        $free = array_values(array_diff($this->teacherIds, $busy[$day][$p] ?? []));
                        $teacher = $free === [] ? null : $free[($class['order'] + $p) % count($free)];
                        if ($teacher !== null) {
                            $busy[$day][$p][] = $teacher;
                        }
                        $rows[] = $this->row([
                            'academic_year_id' => $this->yearId, 'class_id' => $class['id'], 'section_id' => $sectionId,
                            'day' => $day, 'period' => $p + 1, 'starts_at' => $start, 'ends_at' => $end,
                            'subject_id' => $subject['id'], 'staff_id' => $teacher, 'room' => (string) (101 + $class['order']),
                        ]);
                    }
                }
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('class_routines')->insert($chunk);
        }
    }

    private function seedNotices(): void
    {
        $notices = [
            ['Annual Sports Day', 'বার্ষিক ক্রীড়া প্রতিযোগিতা', 'The annual sports day will be held on the school ground next Thursday from 9 am. Students should come in sports uniform.', 'আগামী বৃহস্পতিবার সকাল ৯টায় স্কুল মাঠে বার্ষিক ক্রীড়া প্রতিযোগিতা অনুষ্ঠিত হবে। শিক্ষার্থীরা খেলার পোশাকে আসবে।', 'all', 2],
            ['Annual Exam Results', 'বার্ষিক পরীক্ষার ফলাফল', 'Annual exam results will be published on 10 December. Guardians can see them in the parent portal.', 'বার্ষিক পরীক্ষার ফলাফল ১০ ডিসেম্বর প্রকাশ করা হবে। অভিভাবকরা প্যারেন্ট পোর্টালে দেখতে পারবেন।', 'parents', 4],
            ['Winter Vacation', 'শীতকালীন ছুটি', 'The school will remain closed for winter vacation from 15 December to 31 December.', '১৫ ডিসেম্বর থেকে ৩১ ডিসেম্বর পর্যন্ত শীতকালীন ছুটির জন্য স্কুল বন্ধ থাকবে।', 'all', 1],
            ['Fee Payment Reminder', 'বেতন পরিশোধের অনুস্মারক', 'Please clear this month\'s tuition by the 10th. You can pay by cash at the office or by bKash and Nagad.', 'অনুগ্রহ করে ১০ তারিখের মধ্যে এ মাসের বেতন পরিশোধ করুন। অফিসে নগদ অথবা বিকাশ ও নগদে পরিশোধ করা যাবে।', 'parents', 6],
            ['Teachers Meeting', 'শিক্ষক সভা', 'All teachers are requested to attend the result preparation meeting on Sunday at 2 pm.', 'রবিবার দুপুর ২টায় ফলাফল প্রস্তুতি সভায় সকল শিক্ষককে উপস্থিত থাকার অনুরোধ করা হলো।', 'teachers', 3],
            ['Victory Day Celebration', 'বিজয় দিবস উদযাপন', 'Students will take part in the Victory Day programme on 16 December. Drawing and recitation competitions will be held.', '১৬ ডিসেম্বর বিজয় দিবসের অনুষ্ঠানে শিক্ষার্থীরা অংশ নেবে। চিত্রাঙ্কন ও আবৃত্তি প্রতিযোগিতা অনুষ্ঠিত হবে।', 'all', 0],
            ['Parent Teacher Meeting', 'অভিভাবক সমাবেশ', 'A parent teacher meeting will be held on Saturday at 10 am to discuss the annual results.', 'বার্ষিক ফলাফল নিয়ে আলোচনার জন্য শনিবার সকাল ১০টায় অভিভাবক সমাবেশ অনুষ্ঠিত হবে।', 'parents', 9],
            ['Dengue Awareness', 'ডেঙ্গু সচেতনতা', 'Please make sure your child wears full sleeve clothes and uses mosquito repellent during the dengue season.', 'ডেঙ্গু মৌসুমে আপনার সন্তান যেন ফুলহাতা জামা পরে ও মশা নিরোধক ব্যবহার করে তা নিশ্চিত করুন।', 'all', 30],
        ];

        foreach ($notices as [$title, $titleBn, $body, $bodyBn, $audience, $daysAgo]) {
            $sentAt = $this->today->subDays($daysAgo)->setTime(10, 30);
            $this->insert('notices', [
                'title' => $title, 'title_bn' => $titleBn, 'body' => $body, 'body_bn' => $bodyBn, 'audience' => $audience,
                'channel' => 'app', 'sent_at' => $sentAt, 'created_by' => $this->userIds['owner'],
            ], $sentAt);
        }
    }

    private function seedExpenses(): void
    {
        $categories = [
            'rent' => ['Building Rent', 'বাড়ি ভাড়া'], 'utility' => ['Utilities', 'ইউটিলিটি বিল'], 'stationery' => ['Stationery', 'স্টেশনারি'],
            'maintenance' => ['Maintenance', 'রক্ষণাবেক্ষণ'], 'event' => ['Events', 'অনুষ্ঠান'], 'internet' => ['Internet', 'ইন্টারনেট'],
            'cleaning' => ['Cleaning', 'পরিচ্ছন্নতা'],
        ];
        $ids = [];
        foreach ($categories as $key => [$name, $nameBn]) {
            $ids[$key] = $this->insert('expense_categories', ['name' => $name, 'name_bn' => $nameBn]);
        }

        for ($month = 1; $month <= $this->today->month; $month++) {
            $start = CarbonImmutable::create($this->today->year, $month, 1);
            $lastDay = $month === $this->today->month ? $this->today->day : $start->daysInMonth;
            $entries = [
                ['rent', 6500000, 'Mr. Shamsul Haque (landlord)', 'Monthly building rent', 5],
                ['utility', mt_rand(380000, 620000), 'DPDC', 'Electricity bill', 10],
                ['utility', mt_rand(60000, 90000), 'Dhaka WASA', 'Water bill', 12],
                ['internet', 150000, 'Link3 Technologies', 'Office internet', 7],
                ['stationery', mt_rand(150000, 450000), 'Nilkhet Book Center', 'Chalk, markers and exercise books', 15],
                ['cleaning', mt_rand(80000, 150000), 'Local market', 'Cleaning supplies', 18],
            ];
            if (mt_rand(0, 1) === 1) {
                $entries[] = ['maintenance', mt_rand(200000, 900000), 'Rahman Electric', 'Fan and light repair', 20];
            }
            if (in_array($month, [2, 3, 12], true)) {
                $entries[] = ['event', mt_rand(1500000, 3500000), 'Decorator and caterer', $month === 2 ? 'Language Day programme' : ($month === 3 ? 'Independence Day programme' : 'Annual sports day'), 22];
            }

            foreach ($entries as [$cat, $amount, $payee, $note, $day]) {
                if ($day > $lastDay) {
                    continue;
                }
                $this->insert('expenses', [
                    'expense_category_id' => $ids[$cat], 'spent_on' => $start->setDay($day)->toDateString(), 'amount' => $amount,
                    'payee' => $payee, 'note' => $note, 'recorded_by' => $this->userIds['accountant'],
                ], $start->setDay($day));
            }
        }
    }

    private function seedInventory(): void
    {
        $items = [
            ['Chalk box', 'box', 10, 60, 52], ['Whiteboard marker', 'pcs', 20, 150, 138], ['Exercise book', 'pcs', 100, 800, 640],
            ['A4 paper', 'ream', 5, 40, 37], ['Printer toner', 'pcs', 2, 6, 5], ['Crayon set', 'box', 15, 120, 112],
            ['Hand wash', 'bottle', 10, 48, 41], ['First aid kit', 'box', 2, 5, 2], ['Football', 'pcs', 2, 6, 3], ['Plastic chair', 'pcs', 10, 40, 4],
        ];

        foreach ($items as [$name, $unit, $threshold, $received, $used]) {
            $itemId = $this->insert('inventory_items', ['name' => $name, 'unit' => $unit, 'low_stock_threshold' => $threshold]);
            $receivedAt = $this->today->subMonths(mt_rand(3, 8));
            $this->insert('stock_movements', [
                'inventory_item_id' => $itemId, 'type' => 'in', 'quantity' => $received, 'reason' => 'Purchase',
                'note' => 'Bought from Nilkhet market', 'user_id' => $this->userIds['accountant'],
            ], $receivedAt);
            $this->insert('stock_movements', [
                'inventory_item_id' => $itemId, 'type' => 'out', 'quantity' => -$used, 'reason' => 'Issued to classes',
                'note' => null, 'user_id' => $this->userIds['accountant'],
            ], $this->today->subDays(mt_rand(1, 40)));
        }
    }

    private function seedTransport(): void
    {
        $routes = [
            ['Dhaka Metro-Cha 11-2345', 'Md. Selim', '01711998877', 14, 'Mohammadpur Route', 'মোহাম্মদপুর রুট', ['Town Hall', 'Asad Gate', 'Shankar']],
            ['Dhaka Metro-Cha 13-6789', 'Abdul Mannan', '01811776655', 12, 'Lalmatia Route', 'লালমাটিয়া রুট', ['Lalmatia Block D', 'Kalabagan', 'Science Lab']],
            ['Dhaka Metro-Cha 15-1122', 'Rafiq Mia', '01911554433', 10, 'Rayer Bazar Route', 'রায়েরবাজার রুট', ['Rayer Bazar', 'Jigatola', 'Hazaribagh']],
        ];

        $riders = $this->enrollments;
        shuffle($riders);
        $offset = 0;

        foreach ($routes as [$van, $driver, $mobile, $capacity, $name, $nameBn, $stops]) {
            $vehicleId = $this->insert('transport_vehicles', ['van_number' => $van, 'driver_name' => $driver, 'driver_mobile' => $mobile, 'capacity' => $capacity]);
            $routeId = $this->insert('transport_routes', ['vehicle_id' => $vehicleId, 'name' => $name, 'name_bn' => $nameBn, 'stops' => implode("\n", $stops)]);

            foreach (array_slice($riders, $offset, $capacity - mt_rand(1, 3)) as $rider) {
                $this->insert('transport_assignments', ['route_id' => $routeId, 'enrollment_id' => $rider['enrollment'], 'stop' => $stops[array_rand($stops)], 'monthly_fee' => 150000]);
                $offset++;
            }
        }
    }

    private function seedCertificates(): void
    {
        $issued = [
            ['testimonial', 7, 'Excellent', 'Stood first in Class 5 annual examination.'],
            ['testimonial', 7, 'Good', null],
            ['bonafide', 4, 'Good', 'Issued for passport application.'],
            ['bonafide', 2, 'Good', 'Issued for bank account opening.'],
            ['merit', 6, 'Excellent', 'First position in the inter-school drawing competition.'],
            ['merit', 5, 'Excellent', 'Champion, annual sports day 100 m race.'],
            ['transfer', 5, 'Good', 'Family moving to Chattogram.'],
            ['bonafide', 3, 'Good', 'Issued for visa application.'],
        ];

        $serial = 0;
        foreach ($issued as $i => [$type, $classOrder, $conduct, $remarks]) {
            $candidates = array_values(array_filter($this->enrollments, fn (array $e): bool => $e['class'] === $classOrder));
            $student = $candidates[($i * 5) % count($candidates)];
            $issuedOn = $this->today->subDays(3 + $i * 9);
            $serial++;

            $this->insert('certificates', [
                'student_id' => $student['student'], 'academic_year_id' => $this->yearId,
                'serial_no' => sprintf('CERT-%d-%05d', $issuedOn->year, $serial), 'type' => $type,
                'issued_on' => $issuedOn->toDateString(),
                'leaving_date' => $type === 'transfer' ? $issuedOn->toDateString() : null,
                'conduct' => $conduct, 'remarks' => $remarks, 'issued_by' => $this->userIds['owner'],
            ], $issuedOn);
        }

        DB::table('certificate_sequences')->insert(['school_id' => $this->schoolId, 'year' => $this->today->year, 'next_no' => $serial + 1]);
    }

    /**
     * @param  array<string, true>  $used
     */
    private function uniqueMobile(array &$used): string
    {
        $prefixes = ['013', '014', '015', '016', '017', '018', '019'];
        do {
            $mobile = $prefixes[array_rand($prefixes)].str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
        } while (isset($used[$mobile]));
        $used[$mobile] = true;

        return $mobile;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function insert(string $table, array $values, ?CarbonImmutable $at = null): int
    {
        return (int) DB::table($table)->insertGetId($this->row($values, $at));
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function row(array $values, ?CarbonImmutable $at = null): array
    {
        $at ??= $this->today->subYear()->setTime(9, 0);

        return ['school_id' => $this->schoolId, ...$values, 'created_at' => $at, 'updated_at' => $at];
    }
}
