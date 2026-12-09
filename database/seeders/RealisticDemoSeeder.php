<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\AccessControl\Models\ActivityLog;
use App\Modules\AccessControl\Models\Role;
use App\Modules\Grading\Actions\CalculateFinalGradeAction;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Grading\Models\SumatifAssessment;
use App\Modules\Grading\Models\SumatifScore;
use App\Modules\Grading\Support\CompetencyNarrativeBuilder;
use App\Modules\Homeroom\Models\Extracurricular;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RealisticDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Isi database dengan data dummy realistis penuh:
     * - 1 Super Admin, 1 Proktor, dan 20 Guru
     * - 135 Siswa aktif lintas kelas VII A–IX B dengan biodata lengkap
     * - Mapel KURMED lengkap + mapel Diniyah khas Pesantren Persatuan Islam (PERSIS)
     * - Nilai lengkap Sumatif, PTS, PAS, HPA, Capaian Kompetensi (termasuk nilai bagus & nilai kurang)
     * - Ekskul, Absensi, Kepribadian, Prestasi, dan Catatan Wali Kelas siap cetak rapor.
     */
    public function run(): void
    {
        $this->call([
            AccessControlSeeder::class,
        ]);

        mt_srand(20261209);

        $defaultPassword = Hash::make(User::DEFAULT_PASSWORD);
        $roles = Role::query()->get()->keyBy('slug');

        $superadmin = User::query()->updateOrCreate(
            ['nuptk' => User::SUPERADMIN_NUPTK],
            [
                'name' => 'Super Admin Madrasah',
                'email' => User::SUPERADMIN_EMAIL,
                'nik' => null,
                'password' => $defaultPassword,
                'encrypted_password' => User::DEFAULT_PASSWORD,
                'is_active' => true,
                'is_system_superadmin' => true,
            ],
        );
        $superadmin->roles()->sync([$roles['superadmin']->id]);

        $proktor = User::query()->updateOrCreate(
            ['email' => 'proktor@contoh.test'],
            [
                'name' => 'Rahmat Hidayat, S.Kom.',
                'nuptk' => '9126000000000099',
                'nik' => '3204990000000099',
                'password' => $defaultPassword,
                'encrypted_password' => User::DEFAULT_PASSWORD,
                'is_active' => true,
            ],
        );
        $proktor->roles()->sync([$roles['proktor']->id]);

        $teachers = $this->seedTeachers($roles, $defaultPassword);

        SchoolProfile::query()->updateOrCreate(
            ['id' => 1],
            array_merge(
                SchoolProfile::defaultPrintSettings(EducationLevel::DEFAULT_TYPE),
                [
                    'name' => 'MTs Persatuan Islam Al-Falah',
                    'school_type' => EducationLevel::DEFAULT_TYPE,
                    'institution_label' => 'Madrasah',
                    'student_label' => 'Santri',
                    'headmaster_title' => 'Kepala Madrasah',
                    'nsm' => '121232049999',
                    'npsn' => '20279999',
                    'mudir' => $teachers[12]->name,
                    'mudir_nip' => '197604122005011003',
                    'curriculum_head' => $teachers[11]->name,
                    'address' => 'Jl. Raya Pesantren No. 99, Kab. Bandung, Jawa Barat',
                    'phone' => '(022) 8590-9999',
                    'app_name' => 'RDM Pesantren',
                    'app_tagline' => 'Rapor Digital Madrasah Tsanawiyah',
                    'login_help_text' => 'Gunakan Email atau NUPTK yang terdaftar untuk masuk ke sistem RDM.',
                    'default_user_password' => User::DEFAULT_PASSWORD,
                    'print_kop_line1' => 'KEMENTERIAN AGAMA REPUBLIK INDONESIA',
                    'print_kop_line2' => 'PESANTREN PERSATUAN ISLAM AL-FALAH',
                    'print_kop_line3' => 'MADRASAH TSANAWIYAH AL-FALAH (DUMMY)',
                    'print_kop_line4' => 'Jl. Raya Pesantren No. 99 Kec. Rancaekek Kab. Bandung Telp. (022) 8590-9999',
                    'print_cover_regency' => 'Kabupaten Bandung',
                    'print_cover_province' => 'Jawa Barat',
                    'print_phase' => 'D',
                    'print_show_attachment_watermark' => true,
                    'setup_completed_at' => now(),
                ],
            ),
        );

        AcademicPeriod::query()->update(['is_active' => false]);
        $period = AcademicPeriod::query()->updateOrCreate(
            ['academic_year' => '2025/2026', 'semester' => 'ganjil'],
            [
                'is_active' => true,
                'report_place' => 'Kabupaten Bandung',
                'report_date' => '2025-12-20',
                'watermark_text' => 'MTs Persis Al-Falah',
                'show_watermark' => false,
                'top_rank_limit' => 5,
                'default_weight_nh' => 60,
                'default_weight_pts' => 15,
                'default_weight_pas' => 25,
                'min_attendance_percent' => 80,
                'max_unfinished_subjects' => 2,
                'min_attitude_score' => 70,
            ],
        );

        $curriculum = Curriculum::query()->updateOrCreate(
            ['code' => 'KURMED'],
            ['name' => 'Kurikulum Merdeka Terpadu PERSIS', 'is_default' => true],
        );

        [$subjects, $subjectTpTemplates] = $this->seedSubjects($curriculum->id);
        $classrooms = $this->seedClassrooms($period->id, $curriculum->id, $teachers);
        $assignments = $this->seedTeachingAssignments($period->id, $classrooms, $subjects, $teachers);
        $studentsByClassroom = $this->seedStudents($period->id, $classrooms);

        $this->seedAcademicGrades(
            assignments: $assignments,
            studentsByClassroom: $studentsByClassroom,
            subjectTpTemplates: $subjectTpTemplates,
        );

        $this->seedHomeroomAndExtras($period->id, $classrooms, $studentsByClassroom, $teachers);

        ActivityLog::query()->create([
            'user_id' => $proktor->id,
            'actor_label' => $proktor->name,
            'level' => 'Proktor',
            'description' => 'Generasi data dummy lengkap 135 santri, 20 guru, mapel KURMED + PERSIS, dan nilai semester ganjil 2025/2026.',
            'status' => 'Berhasil',
        ]);
    }

    /**
     * Buat tepat 20 akun guru fiktif dengan kombinasi peran realistis (wali kelas, pembina ekskul, admin, mudir).
     *
     * @param  Collection<string, Role>  $roles
     * @return list<User>
     */
    private function seedTeachers(Collection $roles, string $hashedPassword): array
    {
        $teacherCatalog = [
            // 0..5: Guru Mapel + Wali Kelas (masing-masing pegang 1 kelas: VII A, VII B, VIII A, VIII B, IX A, IX B)
            ['Ustadz Ahmad Fauzan, S.Pd.I.', 'guru01@contoh.test', ['guru_mapel', 'wali_kelas']],
            ['Ustadzah Siti Aminah, S.Pd.', 'guru02@contoh.test', ['guru_mapel', 'wali_kelas']],
            ['Ustadz Muhammad Yusuf, M.Pd.', 'guru03@contoh.test', ['guru_mapel', 'wali_kelas']],
            ['Ustadzah Nurul Hidayati, S.Ag.', 'guru04@contoh.test', ['guru_mapel', 'wali_kelas']],
            ['Ustadz Dede Kurniawan, S.Si.', 'guru05@contoh.test', ['guru_mapel', 'wali_kelas']],
            ['Ustadzah Rina Rahmawati, S.Pd.', 'guru06@contoh.test', ['guru_mapel', 'wali_kelas']],
            // 6..10: Guru Mapel + Pembina Ekskul
            ['Ustadz Iqbal Ramadhan, S.Or.', 'guru07@contoh.test', ['guru_mapel', 'pembina_ekskul']],
            ['Ustadz Abdul Hakim, Lc.', 'guru08@contoh.test', ['guru_mapel', 'pembina_ekskul']],
            ['Ustadz Hendra Gunawan, S.Pd.', 'guru09@contoh.test', ['guru_mapel', 'pembina_ekskul']],
            ['Ustadzah Dewi Lestari, S.Hum.', 'guru10@contoh.test', ['guru_mapel', 'pembina_ekskul']],
            ['Ustadz Farhan Al-Farisi, S.Pd.I.', 'guru11@contoh.test', ['guru_mapel', 'pembina_ekskul']],
            // 11: Guru + Admin Operasional
            ['Ustadz Ridho Maulana, S.Pd.I.', 'guru12@contoh.test', ['guru_mapel', 'admin']],
            // 12: Mudir / Kepala Madrasah merangkap mengajar
            ['Ustadz Dr. H. Irfan Hakim, M.Ag.', 'guru13@contoh.test', ['guru_mapel', 'mudir']],
            // 13..19: Guru Mata Pelajaran Murni
            ['Ustadzah Khadijah Azzahra, Lc.', 'guru14@contoh.test', ['guru_mapel']],
            ['Ustadz Taufik Hidayat, S.Kom.', 'guru15@contoh.test', ['guru_mapel']],
            ['Ustadzah Maya Puspita, S.Pd.', 'guru16@contoh.test', ['guru_mapel']],
            ['Ustadz Asep Saepudin, S.Pd.', 'guru17@contoh.test', ['guru_mapel']],
            ['Ustadzah Nisa Kartika, M.Pd.', 'guru18@contoh.test', ['guru_mapel']],
            ['Ustadz Lukmanul Hakim, S.Ag.', 'guru19@contoh.test', ['guru_mapel']],
            ['Ustadzah Zahra Salsabila, S.Sn.', 'guru20@contoh.test', ['guru_mapel']],
        ];

        $teachers = [];
        foreach ($teacherCatalog as $index => [$name, $email, $roleSlugs]) {
            $seq = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'nuptk' => '91260000000000'.$seq,
                    'nik' => '32049900000000'.$seq,
                    'password' => $hashedPassword,
                    'encrypted_password' => User::DEFAULT_PASSWORD,
                    'is_active' => true,
                    'is_system_superadmin' => false,
                ],
            );

            $roleIds = array_map(
                static fn (string $slug): int => $roles[$slug]->id,
                $roleSlugs,
            );
            $user->roles()->sync($roleIds);

            $teachers[] = $user;
        }

        return $teachers;
    }

    /**
     * Buat struktur kelompok & 28 mata pelajaran sesuai daftar Export-Data-Mapel-KURMED.
     *
     * @return array{0: list<Subject>, 1: array<int, list<string>>}
     */
    private function seedSubjects(int $curriculumId): array
    {
        $gSyariah = SubjectGroup::query()->updateOrCreate(
            ['curriculum_id' => $curriculumId, 'name' => 'Al-Ulum Asy-Syar’iyyah'],
            ['sort_order' => 1],
        );
        $gInsaniyyah = SubjectGroup::query()->updateOrCreate(
            ['curriculum_id' => $curriculumId, 'name' => 'Al-Ulum al-Insyaniyyah'],
            ['sort_order' => 2],
        );
        $gKauniyyah = SubjectGroup::query()->updateOrCreate(
            ['curriculum_id' => $curriculumId, 'name' => 'Al-Ulum al-Kauniyyah'],
            ['sort_order' => 3],
        );

        $catalog = [
            // Al-Ulum Asy-Syar’iyyah
            [$gSyariah->id, 'TAUHID', 'Tauhid', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'memahami makna syahadatain serta pembagian tauhid uluhiyah, rububiyah, dan asma wa sifat',
                'mengidentifikasi perkara yang membatalkan keimanan serta menjauhi syirik dan khurafat',
                'menerapkan keyakinan tauhid murni dalam ibadah dan sikap tawakal sehari-hari',
            ]],
            [$gSyariah->id, 'TAFSIR', 'Tafsir', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'menjelaskan asbabun nuzul dan makna mufradat surat-surat pilihan Juz Amma',
                'menguraikan kandungan pokok ayat-ayat akidah, ibadah, dan akhlak secara runtut',
                'mengaitkan pesan tafsir Al-Qur’an dengan pengamalan kehidupan santri',
            ]],
            [$gSyariah->id, 'TAHFIDZ', 'Tahfidz', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'melafalkan hafalan surat Al-Qur’an sesuai makhraj dan kaidah tajwid yang benar',
                'menyetorkan target hafalan juz Al-Qur’an dengan lancar dan mutqin',
                'menjaga hafalan melalui murajaah harian dengan ketepatan harakat dan waqaf',
            ]],
            [$gSyariah->id, 'HADITS PILIHAN', 'Hadits Pilihan', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'menghafal matan hadis-hadis pilihan tentang niat, keikhlasan, dan amalan utama',
                'menerjemahkan serta menjelaskan isi kandungan hadis pilihan secara tepat',
                'mempraktikkan nilai adab dan sunnah Nabi SAW dari hadis yang dipelajari',
            ]],
            [$gSyariah->id, 'HADITS ADAB', 'Hadits Adab', ['VII' => 70], [
                'menghafal hadis-hadis pendek tentang adab kepada orang tua, guru, dan teman',
                'memahami etika bergaul, berbicara santun, dan menghormati tamu menurut sunnah',
                'membiasakan adab islami sehari-hari di lingkungan pesantren dan rumah',
            ]],
            [$gSyariah->id, 'MUSTHOLAH HADITS', 'Mustholah Hadits', ['IX' => 70], [
                'memahami definisi sanad, matan, rawi, serta pembagian khabar mutawatir dan ahad',
                'mengklasifikasikan hadis shahih, hasan, dan dhaif beserta syarat diterimanya hadis',
                'mengidentifikasi kitab-kitab induk hadis serta perawi utama kutubus sittah',
            ]],
            [$gSyariah->id, 'FIQIH BM', 'Fiqih Bulughul Maram', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'memahami hadis-hadis hukum thaharah, wudhu, dan shalat dalam kitab Bulughul Maram',
                'menguraikan dalil hukum puasa, zakat, dan ibadah mahdhah secara ilmiah',
                'mempraktikkan tata cara ibadah sesuai tuntunan hadis shahih dalam Bulughul Maram',
            ]],
            [$gSyariah->id, 'USFIQ', 'Ushul Fiqih', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'mengenali sumber-sumber hukum Islam utama serta pembagian hukum taklifi',
                'memahami kaidah amr, nahy, am, khash, mutlaq, dan muqayyad secara mendasar',
                'menjelaskan prinsip ittiba’ kepada Al-Qur’an dan Sunnah dalam istinbath hukum',
            ]],
            [$gSyariah->id, 'FAROIDL', 'Faroidl', ['IX' => 70], [
                'memahami rukun, syarat, sebab, dan penghalang pembagian harta warisan dalam Islam',
                'mengidentifikasi kelompok dzawil furudh dan ashabah beserta bagian masing-masing',
                'menghitung pembagian harta waris sederhana sesuai ketentuan ayat mawaris',
            ]],

            // Al-Ulum al-Insyaniyyah
            [$gInsaniyyah->id, 'QH', "Al Qur'an Hadits", ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'membaca Al-Qur’an sesuai hukum tajwid (nun mati, mim mati, dan mad) dengan fasih',
                'menjelaskan isi kandungan ayat dan hadis pokok tentang ketakwaan serta kejujuran',
                'menerapkan sikap cinta Al-Qur’an dan sunnah dalam aktivitas belajar harian',
            ]],
            [$gInsaniyyah->id, 'AA', 'Akidah Ahlak', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'memahami sifat-sifat wajib, mustahil, dan jaiz Allah serta meneladani asmaul husna',
                'menerapkan akhlak terpuji seperti sabar, syukur, tawadhu, dan amanah',
                'menjauhi akhlak tercela serta menjaga adab pergaulan islami sehari-hari',
            ]],
            [$gInsaniyyah->id, 'FIK', 'Fikih', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'memahami ketentuan thaharah, najis, serta shalat fardu dan sunnah dengan benar',
                'menerapkan aturan sujud sahwi, shalat jamak qashar, puasa, dan zakat fitrah',
                'menjelaskan adab muamalah halal haram, kurban, serta aqiqah menurut syariat',
            ]],
            [$gInsaniyyah->id, 'SKI', 'Sejarah Kebudayaan Islam', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'menganalisis dakwah Nabi Muhammad SAW periode Makkah dan pembangunan masyarakat Madinah',
                'menguraikan kemajuan peradaban Islam pada masa Khulafaur Rasyidin hingga Abbasiyah',
                'meneladani semangat keilmuan tokoh ulama klasik dan penyebaran Islam di Nusantara',
            ]],
            [$gInsaniyyah->id, 'KEPERSISAN', 'Kepersisan', ['VIII' => 70, 'IX' => 70], [
                'memahami sejarah berdirinya Jam’iyyah Persatuan Islam (PERSIS) dan tokoh pendirinya',
                'menguraikan garis perjuangan tajdid, dakwah, dan pemurnian akidah ala PERSIS',
                'menunjukkan jati diri santri Persatuan Islam yang berilmu, beradab, dan istiqamah',
            ]],
            [$gInsaniyyah->id, 'BAR', 'Bahasa Arab', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'menguasai mufradat dasar dan ungkapan percakapan (hiwar) keseharian di madrasah',
                'membaca serta memahami teks deskriptif berbahasa Arab berharakat lengkap',
                'menyusun kalimat berbahasa Arab sederhana sesuai kaidah tarkib yang tepat',
            ]],
            [$gInsaniyyah->id, 'BTQ', "Baca Tulis Al'Qur'an", ['VII' => 70, 'VIII' => 70], [
                'menuliskan huruf hijaiyah tunggal dan bersambung sesuai kaidah khat dasar',
                'membaca rangkaian kalimat Al-Qur’an pendek dengan kelancaran makhraj yang baik',
                'menyalin ayat-ayat Al-Qur’an pilihan dengan tulisan rapi serta tanda baca lengkap',
            ]],
            [$gInsaniyyah->id, 'NAHWU', 'Nahwu', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'membedakan pembagian kalam, isim, fi’il, huruf, dan tanda-tanda i’rob dasar',
                'menerapkan kaidah marfu’atul asma, manshubat, serta mubtada khabar dalam kalimat',
                'menguraikan kedudukan kata (i’rob) pada kalimat berbahasa Arab sederhana',
            ]],
            [$gInsaniyyah->id, 'SHOROF', 'Shorof', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'menguasai wazan tsulatsi mujarrad dan mazid dalam perubahan kata kerja bahasa Arab',
                'mempraktikkan tashrif istilahi dan lughawi secara lisan maupun tertulis',
                'mengidentifikasi bentuk sighat fi’il madhi, mudhari’, masdar, dan isim fa’il',
            ]],
            [$gInsaniyyah->id, 'BALAGHOH', 'Balaghoh', ['IX' => 70], [
                'memahami pengantar ilmu ma’ani, bayan, dan badi’ dalam keindahan sastra Arab',
                'mengidentifikasi gaya bahasa tasybih, majaz, dan kinayah dalam teks Arab pilihan',
                'menganalisis keindahan uslub bahasa Al-Qur’an dan syair Arab klasik',
            ]],
            [$gInsaniyyah->id, 'PP', 'Pendidikan Pancasila', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'memahami sejarah perumusan Pancasila serta kedudukan UUD NRI Tahun 1945',
                'menerapkan sikap disiplin norma hukum, musyawarah, dan toleransi kebinekaan',
                'menunjukkan kepedulian sosial serta komitmen persatuan dalam kehidupan berbangsa',
            ]],
            [$gInsaniyyah->id, 'BIND', 'Bahasa Indonesia', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'memahami informasi dan gagasan pokok dari teks deskripsi, narasi, dan eksposisi',
                'menulis teks laporan hasil observasi, pidato, dan tanggapan kritis sesuai EYD',
                'menyajikan gagasan secara lisan dan tertulis dengan struktur kalimat efektif',
            ]],
            [$gInsaniyyah->id, 'BING', 'Bahasa Inggris', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'memahami informasi tersurat dan tersirat dalam teks pendek descriptive dan recount',
                'menggunakan pola kalimat tenses dasar dan kosakata sehari-hari secara tepat',
                'melakukan percakapan sederhana seputar perkenalan, hobi, dan aktivitas sekolah',
            ]],
            [$gInsaniyyah->id, 'IPS', 'Ilmu Pengetahuan Sosial', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'menganalisis kondisi geografis, interaksi antarruang, serta dinamika sosial masyarakat',
                'memahami kegiatan ekonomi produksi, distribusi, konsumsi, dan kewirausahaan dasar',
                'menguraikan sejarah pergerakan nasional Indonesia hingga masa kemerdekaan',
            ]],
            [$gInsaniyyah->id, 'MTK', 'Matematika', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'menyelesaikan operasi bilangan bulat, pecahan, rasio, dan aritmatika sosial',
                'menerapkan bentuk aljabar, persamaan linear, serta fungsi dalam soal terapan',
                'menganalisis bangun datar, bangun ruang sisi lengkung, dan pengolahan data',
            ]],

            // Al-Ulum al-Kauniyyah
            [$gKauniyyah->id, 'IPA', 'Ilmu Pengetahuan Alam', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'melakukan pengukuran besaran fisika serta mengklasifikasikan makhluk hidup secara teliti',
                'menjelaskan sistem organ manusia, pewarisan sifat, dan keseimbangan ekosistem',
                'menerapkan konsep gaya, energi, cahaya, dan listrik dalam percobaan sederhana',
            ]],
            [$gKauniyyah->id, 'INFORMATIKA', 'Informatika', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'menerapkan berpikir komputasional dalam menyusun algoritma dan pemecahan masalah',
                'mengoperasikan perangkat lunak pengolah kata, lembar kerja, dan presentasi',
                'mempraktikkan etika bermedia digital serta menjaga keamanan data pribadi',
            ]],
            [$gKauniyyah->id, 'PJOK', 'Pendidikan Jasmani', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'mempraktikkan teknik dasar permainan bola besar, bola kecil, dan atletik secara benar',
                'meningkatkan kebugaran jasmani melalui latihan daya tahan serta kelenturan tubuh',
                'menerapkan pola hidup bersih, sehat, dan sportivitas selama berolahraga',
            ]],
            [$gKauniyyah->id, 'BSUND', 'Basa Sunda', ['VII' => 70, 'VIII' => 70, 'IX' => 70], [
                'menerapkan undak-usuk basa Sunda secara santun dalam paguneman sehari-hari',
                'membaca serta menulis aksara Sunda, pupuh, dan carita pondok dengan tepat',
                'mengapresiasi ragam seni dan kearifan budaya Sunda di lingkungan sekitar',
            ]],
        ];

        $subjects = [];
        $tpTemplates = [];

        foreach ($catalog as [$groupId, $code, $name, $levels, $templates]) {
            $subject = Subject::query()->updateOrCreate(
                ['curriculum_id' => $curriculumId, 'code' => $code],
                ['subject_group_id' => $groupId, 'name' => $name],
            );

            foreach ($levels as $gradeLevel => $kkm) {
                $subject->gradeLevels()->updateOrCreate(
                    ['grade_level' => $gradeLevel],
                    ['kkm' => $kkm],
                );
            }

            $subjects[] = $subject->load('gradeLevels');
            $tpTemplates[$subject->id] = $templates;
        }

        return [$subjects, $tpTemplates];
    }

    /**
     * Buat 6 rombel kelas VII–IX dengan wali kelas unik 1 guru = 1 kelas.
     *
     * @param  list<User>  $teachers
     * @return list<Classroom>
     */
    private function seedClassrooms(int $periodId, int $curriculumId, array $teachers): array
    {
        $roomSpecs = [
            ['VII', 'VII A', $teachers[0]->id],
            ['VII', 'VII B', $teachers[1]->id],
            ['VIII', 'VIII A', $teachers[2]->id],
            ['VIII', 'VIII B', $teachers[3]->id],
            ['IX', 'IX A', $teachers[4]->id],
            ['IX', 'IX B', $teachers[5]->id],
        ];

        $classrooms = [];
        foreach ($roomSpecs as [$gradeLevel, $name, $homeroomId]) {
            $classrooms[] = Classroom::query()->updateOrCreate(
                ['academic_period_id' => $periodId, 'name' => $name],
                [
                    'curriculum_id' => $curriculumId,
                    'grade_level' => $gradeLevel,
                    'homeroom_teacher_id' => $homeroomId,
                ],
            );
        }

        return $classrooms;
    }

    /**
     * Bagi pengampu mapel di seluruh 6 rombel merata ke seluruh 20 guru.
     *
     * @param  list<Classroom>  $classrooms
     * @param  list<Subject>  $subjects
     * @param  list<User>  $teachers
     * @return list<TeachingAssignment>
     */
    private function seedTeachingAssignments(int $periodId, array $classrooms, array $subjects, array $teachers): array
    {
        $assignments = [];
        $teacherCount = count($teachers);
        $slot = 0;

        foreach ($classrooms as $classroom) {
            foreach ($subjects as $subject) {
                if (! $subject->supportsGradeLevel($classroom->grade_level)) {
                    continue;
                }

                $teacher = $teachers[$slot % $teacherCount];
                $slot++;

                $weeklyHours = in_array($subject->code, ['MTK', 'BIND', 'IPA', 'BAR', 'TAHFIDZ'], true) ? 4 : (in_array($subject->code, ['NAHWU', 'SHOROF', 'BING', 'IPS'], true) ? 3 : 2);

                $assignments[] = TeachingAssignment::query()->updateOrCreate(
                    ['classroom_id' => $classroom->id, 'subject_id' => $subject->id],
                    [
                        'academic_period_id' => $periodId,
                        'teacher_id' => $teacher->id,
                        'weekly_hours' => $weeklyHours,
                        'weight_nh' => 60,
                        'weight_pts' => 15,
                        'weight_pas' => 25,
                        'status' => 'submitted',
                        'submitted_at' => now()->subDays(mt_rand(1, 5)),
                    ],
                );
            }
        }

        return $assignments;
    }

    /**
     * Buat tepat 135 santri dummy dengan sebaran kelas VII A (23), VII B (22), VIII A (23), VIII B (22), IX A (23), IX B (22).
     *
     * @param  list<Classroom>  $classrooms
     * @return array<int, array<int, array{student: Student, tier: string, bias: int}>>
     */
    private function seedStudents(int $periodId, array $classrooms): array
    {
        $maleFirst = [
            'Ahmad', 'Muhammad', 'Fauzan', 'Zaid', 'Rizki', 'Ilham', 'Farhan', 'Hafizh',
            'Bagas', 'Rasyid', 'Fadhil', 'Salman', 'Luqman', 'Hasan', 'Husein', 'Raihan',
            'Naufal', 'Daffa', 'Bintang', 'Alif', 'Ibrahim', 'Umar', 'Hamzah', 'Tariq',
            'Bilal', 'Fikri', 'Yusuf', 'Haris', 'Arif', 'Syafiq',
        ];
        $femaleFirst = [
            'Aisyah', 'Siti', 'Fatimah', 'Khadijah', 'Zahra', 'Nadia', 'Hana', 'Salma',
            'Maryam', 'Rania', 'Hasna', 'Nabila', 'Najwa', 'Putri', 'Salsa', 'Syifa',
            'Alya', 'Dina', 'Rahma', 'Safira', 'Humaira', 'Annisa', 'Luthfiya', 'Muthia',
            'Naila', 'Intan', 'Firda', 'Khansa', 'Azizah', 'Yasmin',
        ];
        $lastNames = [
            'Ramadhan', 'Pratama', 'Hidayat', 'Nugroho', 'Maulana', 'Firdaus', 'Kurniawan', 'Saputra',
            'Wijaya', 'Setiawan', 'Rahman', 'Santoso', 'Permana', 'Gunawan', 'Hakim', 'Subagja',
            'Suryana', 'Muttaqin', 'Mubarok', 'Shiddiq', 'Nurfalah', 'Azhari', 'Kusuma', 'Iskandar',
            'Hermawan', 'Taufik', 'Pramudita', 'Wibowo', 'Lesmana', 'Suherman',
        ];
        $cities = ['Kab. Bandung', 'Kota Bandung', 'Garut', 'Cimahi', 'Sumedang', 'Tasikmalaya', 'Cianjur'];
        $origins = ['MI Persis Al-Falah', 'SDN Cileunyi 01', 'MI Nurul Iman', 'SDN Rancaekek 02', 'MI Baitul Huda', 'SDIT Harapan Umat'];
        $streets = ['Jl. Pesantren', 'Jl. Raya Rancaekek', 'Kp. Bojongloa', 'Jl. Cibiru Indah', 'Kp. Mekarsari', 'Jl. Cileunyi Kulon'];
        $jobs = Student::jobOptions();

        $capacities = [23, 22, 23, 22, 23, 22]; // Total = 135 siswa
        $grouped = [];
        $globalIndex = 0;

        foreach ($classrooms as $classIdx => $classroom) {
            $count = $capacities[$classIdx];
            $gradePrefix = match ($classroom->grade_level) {
                'VII' => '202507',
                'VIII' => '202408',
                default => '202309',
            };
            $birthYearBase = match ($classroom->grade_level) {
                'VII' => 2012,
                'VIII' => 2011,
                default => 2010,
            };

            $grouped[$classroom->id] = [];

            for ($i = 0; $i < $count; $i++) {
                $globalIndex++;
                $isFemale = $globalIndex % 2 === 0;
                $first = $isFemale
                    ? $femaleFirst[($globalIndex * 3 + $i) % count($femaleFirst)]
                    : $maleFirst[($globalIndex * 5 + $i) % count($maleFirst)];
                $middle = $isFemale
                    ? $femaleFirst[($globalIndex * 7 + 2) % count($femaleFirst)]
                    : $maleFirst[($globalIndex * 11 + 3) % count($maleFirst)];
                if ($middle === $first) {
                    $middle = $isFemale ? 'Nur' : 'Abdul';
                }
                $last = $lastNames[($globalIndex * 13 + $classIdx) % count($lastNames)];
                $fullName = "{$first} {$middle} {$last}";

                // Distribusi kemampuan realistis: ~18% unggul, ~47% baik, ~22% cukup, ~13% perlu bimbingan (nilai rendah)
                $tierRoll = $i % 11;
                $tier = match (true) {
                    in_array($tierRoll, [0, 5], true) => 'excellent',
                    in_array($tierRoll, [1, 2, 4, 7, 9], true) => 'good',
                    in_array($tierRoll, [3, 6, 8], true) => 'average',
                    default => 'needs_support',
                };
                // Pastikan beberapa santri di ujung daftar juga ada yang nilainya sangat rendah supaya kontras terlihat
                if ($i === $count - 1 || $i === $count - 2) {
                    $tier = 'needs_support';
                }

                $nis = $gradePrefix.str_pad((string) ($classIdx * 25 + $i + 1), 3, '0', STR_PAD_LEFT);
                $nisn = '01'.str_pad((string) (10000000 + $globalIndex), 8, '0', STR_PAD_LEFT);
                $birthMonth = str_pad((string) (($globalIndex % 12) + 1), 2, '0', STR_PAD_LEFT);
                $birthDay = str_pad((string) (($globalIndex % 27) + 1), 2, '0', STR_PAD_LEFT);
                $city = $cities[$globalIndex % count($cities)];
                $street = $streets[$globalIndex % count($streets)];
                $fatherName = 'H. '.$maleFirst[($globalIndex * 2) % count($maleFirst)].' '.$last;
                $motherName = 'Hj. '.$femaleFirst[($globalIndex * 3) % count($femaleFirst)].' '.$lastNames[($globalIndex + 5) % count($lastNames)];

                $student = Student::query()->updateOrCreate(
                    ['nis' => $nis],
                    [
                        'nisn' => $nisn,
                        'name' => $fullName,
                        'gender' => $isFemale ? 'P' : 'L',
                        'birth_place' => $city,
                        'birth_date' => "{$birthYearBase}-{$birthMonth}-{$birthDay}",
                        'religion' => 'Islam',
                        'family_status' => 'Anak Kandung',
                        'birth_order' => ($globalIndex % 4) + 1,
                        'phone' => '0852'.str_pad((string) (90000000 + $globalIndex), 8, '0', STR_PAD_LEFT),
                        'address' => "{$street} No. ".($globalIndex + 10).", {$city}",
                        'origin_school' => $origins[$globalIndex % count($origins)],
                        'accepted_date' => match ($classroom->grade_level) {
                            'VII' => '2025-07-14',
                            'VIII' => '2024-07-15',
                            default => '2023-07-17',
                        },
                        'accepted_grade' => 'VII',
                        'father_name' => $fatherName,
                        'mother_name' => $motherName,
                        'father_job' => $jobs[2 + ($globalIndex % 6)],
                        'mother_job' => $jobs[1 + ($globalIndex % 5)],
                        'parent_address' => "{$street} No. ".($globalIndex + 10).", {$city}",
                        'status' => 'active',
                    ],
                );

                StudentEnrollment::query()->updateOrCreate(
                    ['academic_period_id' => $periodId, 'student_id' => $student->id],
                    ['classroom_id' => $classroom->id, 'is_active' => true],
                );

                $grouped[$classroom->id][] = [
                    'student' => $student,
                    'tier' => $tier,
                    'bias' => ($globalIndex % 5) - 2,
                ];
            }
        }

        return $grouped;
    }

    /**
     * Isi Sumatif TP, PTS, PAS, dan FinalGrade untuk seluruh 135 santri dan seluruh mapel.
     *
     * @param  list<TeachingAssignment>  $assignments
     * @param  array<int, array<int, array{student: Student, tier: string, bias: int}>>  $studentsByClassroom
     * @param  array<int, list<string>>  $subjectTpTemplates
     */
    private function seedAcademicGrades(array $assignments, array $studentsByClassroom, array $subjectTpTemplates): void
    {
        $calculator = app(CalculateFinalGradeAction::class);
        $now = now();

        foreach ($assignments as $assignment) {
            $assignment->loadMissing(['subject.gradeLevels', 'classroom:id,grade_level']);
            $subject = $assignment->subject;
            $kkm = $subject->kkmForGrade($assignment->classroom?->grade_level);
            $templates = $subjectTpTemplates[$subject->id] ?? [
                "memahami konsep dasar {$subject->name}",
                "menerapkan materi inti {$subject->name}",
                "menyelesaikan latihan evaluasi {$subject->name}",
            ];

            $assessments = collect();
            foreach ($templates as $idx => $summary) {
                $assessments->push(SumatifAssessment::query()->updateOrCreate(
                    ['teaching_assignment_id' => $assignment->id, 'sort_order' => $idx + 1],
                    [
                        'title' => 'Sumatif '.($idx + 1),
                        'material_summary' => $summary,
                        'threshold_score' => $kkm,
                    ],
                ));
            }

            $sumatifRows = [];
            $termExamRows = [];
            $finalGradeRows = [];

            foreach ($studentsByClassroom[$assignment->classroom_id] ?? [] as $entry) {
                /** @var Student $student */
                $student = $entry['student'];
                $tier = $entry['tier'];
                $bias = $entry['bias'];

                // Variasi unik per kombinasi siswa + mapel agar leger terlihat realistis
                $subjectShift = (($student->id * 7 + $subject->id * 11) % 7) - 3;

                [$minBase, $maxBase] = match ($tier) {
                    'excellent' => [89, 98],
                    'good' => [79, 89],
                    'average' => [72, 81],
                    default => [52, 70],
                };

                $tpCollection = collect();
                $dailyScores = [];

                foreach ($assessments as $tpIdx => $assessment) {
                    // Untuk siswa average atau needs_support, 1-2 TP bisa jatuh di bawah KKM supaya deskripsi capaian beragam
                    $extraDrop = ($tier === 'needs_support' && $tpIdx === 1) ? -6 : 0;
                    $raw = mt_rand($minBase, $maxBase) + $bias + $subjectShift + $extraDrop;
                    $score = max(45, min(100, $raw));

                    $dailyScores[] = $score;
                    $sumatifRows[] = [
                        'sumatif_assessment_id' => $assessment->id,
                        'student_id' => $student->id,
                        'score' => $score,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $tpCollection->put($assessment->id, new SumatifScore([
                        'sumatif_assessment_id' => $assessment->id,
                        'student_id' => $student->id,
                        'score' => $score,
                    ]));
                }

                $ptsScore = max(45, min(100, mt_rand($minBase - 2, $maxBase) + $subjectShift));
                $pasScore = max(45, min(100, mt_rand($minBase - 1, $maxBase) + $bias));

                $termExamRows[] = [
                    'teaching_assignment_id' => $assignment->id,
                    'student_id' => $student->id,
                    'pts_score' => $ptsScore,
                    'pas_score' => $pasScore,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $metrics = $calculator->computeStudentMetrics(
                    dailyScores: $dailyScores,
                    ptsScore: $ptsScore,
                    pasScore: $pasScore,
                    weightNh: (int) $assignment->weight_nh,
                    weightPts: (int) $assignment->weight_pts,
                    weightPas: (int) $assignment->weight_pas,
                    kkm: $kkm,
                );

                $narrative = CompetencyNarrativeBuilder::build(
                    subjectName: $subject->name,
                    score: $metrics['hpa'],
                    kkm: $kkm,
                    assessments: $assessments,
                    studentSumatif: $tpCollection,
                );

                $finalGradeRows[] = [
                    'teaching_assignment_id' => $assignment->id,
                    'student_id' => $student->id,
                    'rph' => $metrics['rph'],
                    'pts' => $metrics['pts'],
                    'pas' => $metrics['pas'],
                    'hpa' => $metrics['hpa'],
                    'predicate' => $metrics['predicate'],
                    'is_passed' => $metrics['is_passed'],
                    'competency_description' => $narrative !== '' ? $narrative : null,
                    'is_competency_customized' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('sumatif_scores')->insert($sumatifRows);
            DB::table('term_exam_scores')->insert($termExamRows);
            DB::table('final_grades')->insert($finalGradeRows);
        }
    }

    /**
     * Isi Ekstrakurikuler, Absensi, Kepribadian, Prestasi, dan Catatan Wali Kelas untuk 135 santri.
     *
     * @param  list<Classroom>  $classrooms
     * @param  array<int, array<int, array{student: Student, tier: string, bias: int}>>  $studentsByClassroom
     * @param  list<User>  $teachers
     */
    private function seedHomeroomAndExtras(int $periodId, array $classrooms, array $studentsByClassroom, array $teachers): void
    {
        $ekskulCatalog = [
            ['Gerakan Pramuka', $teachers[6]->id, 'Sabtu, 14.00–16.00 WIB'],
            ['Tahfidz & Qiroatul Qur\'an', $teachers[7]->id, 'Rabu, 15.30–17.00 WIB'],
            ['Bela Diri Thifan Po Khan', $teachers[8]->id, 'Jumat, 15.30–17.00 WIB'],
            ['Muhadharah & Jurnalistik Santri', $teachers[9]->id, 'Selasa, 15.30–16.45 WIB'],
            ['Futsal & Olahraga Prestasi', $teachers[10]->id, 'Kamis, 15.30–17.00 WIB'],
        ];

        $ekskuls = [];
        foreach ($ekskulCatalog as [$name, $coordinatorId, $schedule]) {
            $ekskuls[] = Extracurricular::query()->updateOrCreate(
                ['name' => $name],
                ['coordinator_id' => $coordinatorId, 'schedule' => $schedule],
            );
        }

        $achievementTitles = [
            ['Non-Akademik', 'Juara 1 Musabaqah Hifdzil Qur\'an (MHQ) 3 Juz Tingkat Kabupaten'],
            ['Akademik', 'Juara 2 Olimpiade Matematika Madrasah (KSM) Tingkat Kabupaten'],
            ['Akademik', 'Peringkat 1 Lomba Cerdas Cermat Diniyah & Ke-PERSIS-an'],
            ['Non-Akademik', 'Juara 1 Lomba Pidato Bahasa Arab (Khitobah) Antar-Pesantren'],
            ['Non-Akademik', 'Juara 2 Kejuaraan Bela Diri Thifan Putra/Putri Pelajar'],
            ['Akademik', 'Harapan 1 Olimpiade IPA Terpadu MTs Se-Bandung Raya'],
            ['Non-Akademik', 'Juara 3 Lomba Kaligrafi Kontemporer Pekan Olahraga & Seni Madrasah'],
        ];

        $now = now();
        $attendanceRows = [];
        $personalityRows = [];
        $ekskulRows = [];
        $noteRows = [];
        $achRows = [];

        foreach ($classrooms as $classIdx => $classroom) {
            $entries = $studentsByClassroom[$classroom->id] ?? [];

            foreach ($entries as $idx => $entry) {
                /** @var Student $student */
                $student = $entry['student'];
                $tier = $entry['tier'];

                [$sick, $perm, $absent] = match ($tier) {
                    'excellent' => [mt_rand(0, 1), mt_rand(0, 1), 0],
                    'good' => [mt_rand(0, 2), mt_rand(0, 2), mt_rand(0, 1)],
                    'average' => [mt_rand(1, 3), mt_rand(1, 3), mt_rand(0, 2)],
                    default => [mt_rand(1, 4), mt_rand(1, 3), mt_rand(3, 6)],
                };

                $attendanceRows[] = [
                    'academic_period_id' => $periodId,
                    'classroom_id' => $classroom->id,
                    'student_id' => $student->id,
                    'sick' => $sick,
                    'permission' => $perm,
                    'absent' => $absent,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                [$pMin, $pMax] = match ($tier) {
                    'excellent' => [90, 97],
                    'good' => [82, 90],
                    'average' => [75, 84],
                    default => [65, 74],
                };

                $personalityRows[] = [
                    'academic_period_id' => $periodId,
                    'classroom_id' => $classroom->id,
                    'student_id' => $student->id,
                    'ibadah' => mt_rand($pMin, $pMax),
                    'akhlaq' => mt_rand($pMin, $pMax),
                    'kerajinan' => mt_rand($pMin, $pMax),
                    'kedisiplinan' => mt_rand($pMin, $pMax),
                    'kerapihan' => mt_rand($pMin, $pMax),
                    'kebersihan' => mt_rand($pMin, $pMax),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                // Ikut 1–2 ekskul untuk mayoritas santri (dan 1 ekskul wajib Pramuka/Tahfidz)
                $primaryEkskul = $ekskuls[$idx % count($ekskuls)];
                $ekScore1 = match ($tier) {
                    'excellent' => mt_rand(90, 97),
                    'good' => mt_rand(82, 90),
                    'average' => mt_rand(76, 84),
                    default => mt_rand(68, 76),
                };
                $ekskulRows[] = [
                    'academic_period_id' => $periodId,
                    'extracurricular_id' => $primaryEkskul->id,
                    'student_id' => $student->id,
                    'score' => $ekScore1,
                    'predicate' => $ekScore1 >= 90 ? 'Sangat Baik' : ($ekScore1 >= 80 ? 'Baik' : 'Cukup'),
                    'note' => $ekScore1 >= 85
                        ? 'Aktif mengikuti latihan rutin serta menunjukkan kerja sama tim yang sangat baik.'
                        : 'Perlu meningkatkan kehadiran dan konsistensi latihan mingguan.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($tier === 'excellent' || ($tier === 'good' && $idx % 2 === 0)) {
                    $secondaryEkskul = $ekskuls[($idx + 2) % count($ekskuls)];
                    $ekScore2 = mt_rand(84, 96);
                    $ekskulRows[] = [
                        'academic_period_id' => $periodId,
                        'extracurricular_id' => $secondaryEkskul->id,
                        'student_id' => $student->id,
                        'score' => $ekScore2,
                        'predicate' => $ekScore2 >= 90 ? 'Sangat Baik' : 'Baik',
                        'note' => 'Menunjukkan antusiasme dan perkembangan keterampilan yang konsisten.',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                // Prestasi untuk siswa berprestasi
                if ($tier === 'excellent') {
                    [$achType, $achTitle] = $achievementTitles[($classIdx + $idx) % count($achievementTitles)];
                    $achRows[] = [
                        'academic_period_id' => $periodId,
                        'classroom_id' => $classroom->id,
                        'student_id' => $student->id,
                        'type' => $achType,
                        'title' => $achTitle,
                        'year' => '2025',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $noteText = match ($tier) {
                    'excellent' => "Ananda {$student->name} menunjukkan prestasi akademik dan akhlak mulia yang sangat membanggakan. Pertahankan semangat tafaqquh fid-din dan keteladanan di kelas.",
                    'good' => "Ananda {$student->name} mengikuti pembelajaran dengan tekun dan tertib. Tingkatkan terus kemandirian belajar agar meraih hasil yang lebih optimal di semester berikutnya.",
                    'average' => "Ananda {$student->name} memiliki potensi yang cukup baik, namun perlu lebih fokus dan rajin mengulang pelajaran terutama pada materi hitungan dan bahasa.",
                    default => "Ananda {$student->name} perlu pembinaan intensif dalam kehadiran serta pendampingan khusus dari orang tua/wali untuk menuntaskan beberapa mata pelajaran yang masih di bawah KKM.",
                };

                $noteRows[] = [
                    'academic_period_id' => $periodId,
                    'classroom_id' => $classroom->id,
                    'student_id' => $student->id,
                    'note' => $noteText,
                    'promotion_status' => 'auto',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('student_attendances')->insert($attendanceRows);
        DB::table('student_personalities')->insert($personalityRows);
        DB::table('student_extracurriculars')->insert($ekskulRows);
        DB::table('student_homeroom_notes')->insert($noteRows);

        if ($achRows !== []) {
            DB::table('student_achievements')->insert($achRows);
        }
    }
}
