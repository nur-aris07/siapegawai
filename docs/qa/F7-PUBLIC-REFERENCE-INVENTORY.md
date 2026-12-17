# F7 route reference registry

Static inventory; authorization remains in existing policies and services. Runtime coverage is separate.

| Method | Name | Literal | Resource mapping |
|---|---|---|---|
| GET | `seo.sitemap` | `/sitemap.xml` | KEEP / no persistent route ref |
| GET | `home` | `/` | KEEP / no persistent route ref |
| GET | `questions.index` | `/bank-soal` | KEEP / no persistent route ref |
| GET | `practice.intro` | `/latihan-gratis` | KEEP / no persistent route ref |
| GET | `practice.take` | `/latihan-gratis/kerjakan` | KEEP / no persistent route ref |
| POST | `practice.submit` | `/latihan-gratis/hasil` | KEEP / no persistent route ref |
| GET | `practice.result` | `/latihan-gratis/hasil` | KEEP / no persistent route ref |
| GET | `page.tentang` | `/tentang` | KEEP / no persistent route ref |
| GET | `page.kontak` | `/kontak` | KEEP / no persistent route ref |
| GET | `page.privasi` | `/privasi` | KEEP / no persistent route ref |
| GET | `page.syarat-layanan` | `/syarat-layanan` | KEEP / no persistent route ref |
| GET | `page.kelas` | `/kelas` | KEEP / no persistent route ref |
| GET | `page.paket` | `/paket` | KEEP / no persistent route ref |
| GET | `google.callback` | `/auth/google/callback` | KEEP / no persistent route ref |
| GET | `google.redirect` | `/auth/google` | KEEP / no persistent route ref |
| GET | `google.onboarding` | `/auth/google/lengkapi` | KEEP / no persistent route ref |
| POST | `google.onboarding.store` | `/auth/google/lengkapi` | KEEP / no persistent route ref |
| GET | `register` | `/daftar` | KEEP / no persistent route ref |
| POST | `register.store` | `/daftar` | KEEP / no persistent route ref |
| GET | `login` | `/login` | KEEP / no persistent route ref |
| POST | `login.store` | `/login` | KEEP / no persistent route ref |
| GET | `password.request` | `/lupa-password` | KEEP / no persistent route ref |
| POST | `password.email` | `/lupa-password` | KEEP / no persistent route ref |
| GET | `password.reset` | `/reset-password/{token}` | KEEP / no persistent route ref |
| POST | `password.update` | `/reset-password` | KEEP / no persistent route ref |
| POST | `logout` | `/logout` | KEEP / no persistent route ref |
| GET | `registration.whatsapp` | `/pendaftaran/lanjut-whatsapp` | KEEP / no persistent route ref |
| GET | `registration.status` | `/aktivasi` | KEEP / no persistent route ref |
| POST | `participant.invitation.accept` | `/aktivasi/undangan` | KEEP / no persistent route ref |
| GET | `dashboard` | `/dashboard` | KEEP / no persistent route ref |
| POST | `member.packages.request.store` | `/paket/{plan}/ajukan` | plan: MemberPlan |
| GET | `member.packages.requests.index` | `/paket/pengajuan` | KEEP / no persistent route ref |
| GET | `member.packages.request.receipt` | `/paket/pengajuan/{upgrade}/konfirmasi` | upgrade: PackageUpgradeRequest |
| GET | `member.packages.request` | `/paket/pengajuan/{upgrade}` | upgrade: PackageUpgradeRequest |
| GET | `member.analytics.index` | `/analisis-kemampuan` | KEEP / no persistent route ref |
| POST | `pilot.research` | `/profil/riset` | KEEP / no persistent route ref |
| GET | `member.profile.edit` | `/profil` | KEEP / no persistent route ref |
| POST | `google.link` | `/profil/hubungkan-google` | KEEP / no persistent route ref |
| PATCH | `member.profile.update` | `/profil` | KEEP / no persistent route ref |
| POST | `member.profile.password` | `/profil/password` | KEEP / no persistent route ref |
| GET | `member.classes.index` | `/kelas-saya` | KEEP / no persistent route ref |
| GET | `member.classes.show` | `/kelas-saya/{class}` | class: LearningClass |
| GET | `member.classes.material.media.pdf` | `/kelas-saya/{class}/materi/{material}/media/{media}/pdf` | class: LearningClass, material: LearningMaterial, media: LearningMaterialMedia |
| POST | `member.classes.material.complete` | `/kelas-saya/{class}/materi/{material}/selesai` | class: LearningClass, material: LearningMaterial |
| GET | `member.class-practices.index` | `/` | class: LearningClass |
| GET | `member.class-practices.media` | `/sesi/{attempt}/item/{item}/gambar/{media}` | class: LearningClass, attempt: ClassPracticeAttempt, item: ClassPracticeItem, media: QuestionVersionMedia |
| GET | `member.class-practices.take` | `/sesi/{attempt}` | class: LearningClass, attempt: ClassPracticeAttempt |
| PATCH | `member.class-practices.save` | `/sesi/{attempt}/jawaban` | class: LearningClass, attempt: ClassPracticeAttempt |
| POST | `member.class-practices.submit` | `/sesi/{attempt}/kumpulkan` | class: LearningClass, attempt: ClassPracticeAttempt |
| GET | `member.class-practices.result` | `/sesi/{attempt}/hasil` | class: LearningClass, attempt: ClassPracticeAttempt |
| GET | `member.class-practices.review` | `/sesi/{attempt}/ulasan` | class: LearningClass, attempt: ClassPracticeAttempt |
| POST | `member.class-practices.review.state` | `/sesi/{attempt}/ulasan/{item}` | class: LearningClass, attempt: ClassPracticeAttempt, item: ClassPracticeItem |
| GET | `member.class-practices.show` | `/{practice}` | class: LearningClass, practice: ClassPractice |
| POST | `member.class-practices.start` | `/{practice}/mulai` | class: LearningClass, practice: ClassPractice |
| GET | `member.quick-quizzes.index` | `/` | KEEP / no persistent route ref |
| GET | `member.quick-quizzes.history` | `/riwayat` | KEEP / no persistent route ref |
| GET | `member.quick-quizzes.analytics` | `/analisis` | KEEP / no persistent route ref |
| GET | `member.quick-quizzes.media` | `/sesi/{attempt}/item/{item}/gambar/{media}` | attempt: QuickQuizAttempt, item: QuickQuizVersionItem, media: QuestionVersionMedia |
| GET | `member.quick-quizzes.take` | `/sesi/{attempt}` | attempt: QuickQuizAttempt |
| POST | `member.quick-quizzes.answer` | `/sesi/{attempt}/jawab` | attempt: QuickQuizAttempt |
| POST | `member.quick-quizzes.next` | `/sesi/{attempt}/lanjut` | attempt: QuickQuizAttempt |
| GET | `member.quick-quizzes.result` | `/sesi/{attempt}/hasil` | attempt: QuickQuizAttempt |
| GET | `member.quick-quizzes.review` | `/sesi/{attempt}/ulasan` | attempt: QuickQuizAttempt |
| POST | `member.quick-quizzes.review.mark` | `/sesi/{attempt}/ulasan/{answer}/tandai` | attempt: QuickQuizAttempt, answer: QuickQuizAttemptAnswer |
| POST | `member.quick-quizzes.review.unmark` | `/sesi/{attempt}/ulasan/{answer}/batalkan` | attempt: QuickQuizAttempt, answer: QuickQuizAttemptAnswer |
| GET | `member.quick-quizzes.show` | `/{quiz}` | quiz: QuickQuiz |
| POST | `member.quick-quizzes.start` | `/{quiz}/mulai` | quiz: QuickQuiz |
| GET | `member.tryouts.index` | `/` | KEEP / no persistent route ref |
| GET | `member.tryouts.history` | `/riwayat` | KEEP / no persistent route ref |
| POST | `member.tryouts.start` | `/{package}/mulai` | package: TryoutPackage |
| GET | `member.tryouts.media` | `/sesi/{attempt}/item/{item}/gambar/{media}` | attempt: TryoutAttempt, item: TryoutPackageItem, media: QuestionVersionMedia |
| GET | `member.tryouts.take` | `/sesi/{attempt}` | attempt: TryoutAttempt |
| PATCH | `member.tryouts.save` | `/sesi/{attempt}/jawaban` | attempt: TryoutAttempt |
| POST | `member.tryouts.submit` | `/sesi/{attempt}/kumpulkan` | attempt: TryoutAttempt |
| GET | `member.tryouts.result` | `/sesi/{attempt}/hasil` | attempt: TryoutAttempt |
| GET | `member.tryouts.review` | `/sesi/{attempt}/ulasan` | attempt: TryoutAttempt |
| POST | `member.tryouts.review.state` | `/sesi/{attempt}/ulasan/{item}` | attempt: TryoutAttempt, item: TryoutPackageItem |
| GET | `admin.dashboard` | `/` | KEEP / no persistent route ref |
| GET | `admin.classes.index` | `/kelas` | KEEP / no persistent route ref |
| POST | `admin.classes.store` | `/kelas` | KEEP / no persistent route ref |
| GET | `admin.classes.edit` | `/kelas/{class}/edit` | class: LearningClass |
| GET | `admin.classes.monitoring.index` | `/kelas/{class}/monitoring` | class: LearningClass |
| GET | `admin.classes.monitoring.show` | `/kelas/{class}/monitoring/peserta/{user}` | class: LearningClass, user: User |
| PUT | `admin.classes.update` | `/kelas/{class}` | class: LearningClass |
| POST | `admin.classes.chapters.store` | `/kelas/{class}/bab` | class: LearningClass |
| POST | `admin.classes.media.pdf` | `/kelas/{class}/materi/{material}/media/pdf` | class: LearningClass, material: LearningMaterial |
| POST | `admin.classes.media.video` | `/kelas/{class}/materi/{material}/media/video` | class: LearningClass, material: LearningMaterial |
| POST | `admin.classes.media.remove` | `/kelas/{class}/materi/{material}/media/{media}/hapus` | class: LearningClass, material: LearningMaterial, media: LearningMaterialMedia |
| GET | `admin.classes.media.download` | `/kelas/{class}/materi/{material}/media/{media}/unduh` | class: LearningClass, material: LearningMaterial, media: LearningMaterialMedia |
| POST | `admin.classes.material.store` | `/kelas/{class}/materi` | class: LearningClass |
| PUT | `admin.classes.material.update` | `/kelas/{class}/materi/{material}` | class: LearningClass, material: LearningMaterial |
| POST | `admin.classes.material.publish` | `/kelas/{class}/materi/{material}/terbit` | class: LearningClass, material: LearningMaterial |
| POST | `admin.classes.material.revision.start` | `/kelas/{class}/materi/{material}/revisi` | class: LearningClass, material: LearningMaterial |
| PUT | `admin.classes.material.revision.update` | `/kelas/{class}/materi/{material}/revisi` | class: LearningClass, material: LearningMaterial |
| POST | `admin.classes.material.revision.publish` | `/kelas/{class}/materi/{material}/revisi/terbit` | class: LearningClass, material: LearningMaterial |
| POST | `admin.classes.enroll` | `/kelas/{class}/peserta` | class: LearningClass |
| POST | `admin.classes.revoke` | `/kelas/{class}/peserta/{user}/cabut` | class: LearningClass, user: User |
| GET | `admin.class-practices.index` | `/` | class: LearningClass |
| GET | `admin.class-practices.search` | `/cari-soal` | class: LearningClass |
| GET | `admin.class-practices.create` | `/buat` | class: LearningClass |
| POST | `admin.class-practices.store` | `/` | class: LearningClass |
| GET | `admin.class-practices.edit` | `/{practice}/edit` | class: LearningClass, practice: ClassPractice |
| PUT | `admin.class-practices.update` | `/{practice}` | class: LearningClass, practice: ClassPractice |
| POST | `admin.class-practices.publish` | `/{practice}/terbit` | class: LearningClass, practice: ClassPractice |
| POST | `admin.class-practices.archive` | `/{practice}/arsip` | class: LearningClass, practice: ClassPractice |
| GET | `admin.quick-quizzes.index` | `/quiz-kilat` | KEEP / no persistent route ref |
| GET | `admin.quick-quizzes.search` | `/quiz-kilat/cari-soal` | KEEP / no persistent route ref |
| GET | `admin.quick-quizzes.create` | `/quiz-kilat/buat` | KEEP / no persistent route ref |
| POST | `admin.quick-quizzes.store` | `/quiz-kilat` | KEEP / no persistent route ref |
| GET | `admin.quick-quizzes.edit` | `/quiz-kilat/{quiz}/edit` | quiz: QuickQuiz |
| PUT | `admin.quick-quizzes.update` | `/quiz-kilat/{quiz}` | quiz: QuickQuiz |
| POST | `admin.quick-quizzes.revision.start` | `/quiz-kilat/{quiz}/revisi` | quiz: QuickQuiz |
| POST | `admin.quick-quizzes.publish` | `/quiz-kilat/{quiz}/terbit` | quiz: QuickQuiz |
| POST | `admin.quick-quizzes.archive` | `/quiz-kilat/{quiz}/arsip` | quiz: QuickQuiz |
| GET | `admin.qq-quota.index` | `/quiz-kilat-kuota` | KEEP / no persistent route ref |
| PUT | `admin.qq-quota.update` | `/quiz-kilat-kuota/paket/{plan}` | plan: MemberPlan |
| GET | `admin.security.edit` | `/keamanan` | KEEP / no persistent route ref |
| GET | `admin.packages.index` | `/paket` | KEEP / no persistent route ref |
| POST | `admin.packages.store` | `/paket` | KEEP / no persistent route ref |
| GET | `admin.packages.ordering` | `/paket/urutan` | KEEP / no persistent route ref |
| POST | `admin.packages.ordering.save` | `/paket/urutan` | KEEP / no persistent route ref |
| GET | `admin.packages.requests` | `/paket/pengajuan` | KEEP / no persistent route ref |
| GET | `admin.packages.requests.receipt` | `/paket/pengajuan/{upgrade}/konfirmasi` | upgrade: PackageUpgradeRequest |
| POST | `admin.packages.requests.decide` | `/paket/pengajuan/{upgrade}/keputusan` | upgrade: PackageUpgradeRequest |
| GET | `admin.learning.content-access` | `/program-belajar/klasifikasi` | KEEP / no persistent route ref |
| POST | `admin.learning.content-access.save` | `/program-belajar/klasifikasi` | KEEP / no persistent route ref |
| GET | `admin.packages.content-access` | `/paket/akses-konten` | KEEP / no persistent route ref |
| POST | `admin.packages.content-access.save` | `/paket/akses-konten` | KEEP / no persistent route ref |
| GET | `admin.packages.show` | `/paket/{plan}` | plan: MemberPlan |
| POST | `admin.packages.preview` | `/paket/{plan}/pratinjau` | plan: MemberPlan |
| PUT | `admin.packages.draft.update` | `/paket/{plan}/draft` | plan: MemberPlan |
| POST | `admin.packages.revision` | `/paket/{plan}/revisi` | plan: MemberPlan |
| POST | `admin.packages.publish` | `/paket/{plan}/terbit` | plan: MemberPlan |
| POST | `admin.packages.discard` | `/paket/{plan}/batalkan-draft` | plan: MemberPlan |
| POST | `admin.packages.availability` | `/paket/{plan}/ketersediaan` | plan: MemberPlan |
| GET | `admin.site-settings.index` | `/website` | KEEP / no persistent route ref |
| POST | `admin.site-settings.preview` | `/website/pratinjau` | KEEP / no persistent route ref |
| PUT | `admin.site-settings.update` | `/website` | KEEP / no persistent route ref |
| GET | `admin.account-emails.index` | `/email` | KEEP / no persistent route ref |
| GET | `admin.account-emails.preview` | `/email/pratinjau/{kind}` | KEEP / no persistent route ref |
| POST | `admin.account-emails.test` | `/email/uji` | KEEP / no persistent route ref |
| POST | `admin.account-emails.retry` | `/email/{outbox}/antrekan` | outbox: AccountEmailOutbox |
| POST | `admin.account-emails.resend` | `/email/{outbox}/kirim-ulang` | outbox: AccountEmailOutbox |
| POST | `admin.security.password` | `/keamanan/password` | KEEP / no persistent route ref |
| GET | `admin.participants.index` | `/peserta` | KEEP / no persistent route ref |
| GET | `admin.participants.create` | `/peserta/tambah` | KEEP / no persistent route ref |
| POST | `admin.participants.store` | `/peserta` | KEEP / no persistent route ref |
| POST | `admin.participants.invitation.resend` | `/peserta/{user}/undangan/kirim-ulang` | user: User |
| POST | `pilot.revoke` | `/peserta/{user}/pilot-revoke` | user: User |
| GET | `admin.participants.show` | `/peserta/{user}` | user: User |
| POST | `admin.participants.plan` | `/peserta/{user}/paket` | user: User |
| POST | `admin.participants.status` | `/peserta/{user}/status` | user: User |
| GET | `registration.index` | `/registrasi` | KEEP / no persistent route ref |
| GET | `registration.show` | `/registrasi/{user}` | user: User |
| POST | `registration.decide` | `/registrasi/{user}/keputusan` | user: User |
| GET | `admin.bulk-assignment.search` | `/penugasan-massal/{domain}/{target}/cari` | target: @domain |
| POST | `admin.bulk-assignment.preview` | `/penugasan-massal/{domain}/{target}/pratinjau` | target: @domain |
| POST | `admin.bulk-assignment.confirm` | `/penugasan-massal/{domain}/{target}/konfirmasi` | target: @domain |
| GET | `questions.import.index` | `/soal/impor` | KEEP / no persistent route ref |
| POST | `questions.import.upload` | `/soal/impor` | KEEP / no persistent route ref |
| GET | `questions.import.zip-template` | `/soal/impor/template-zip` | KEEP / no persistent route ref |
| GET | `questions.import.template` | `/soal/impor/template` | KEEP / no persistent route ref |
| GET | `questions.import.references` | `/soal/impor/referensi` | KEEP / no persistent route ref |
| GET | `questions.import.show` | `/soal/impor/{batch}` | KEEP / no persistent route ref |
| GET | `questions.import.media-preview` | `/soal/impor/{batch}/gambar/{index}` | KEEP / no persistent route ref |
| GET | `questions.import.errors` | `/soal/impor/{batch}/kesalahan` | KEEP / no persistent route ref |
| POST | `questions.import.confirm` | `/soal/impor/{batch}/konfirmasi` | KEEP / no persistent route ref |
| DELETE | `questions.import.discard` | `/soal/impor/{batch}` | KEEP / no persistent route ref |
| GET | `questions.qc.index` | `/soal/qc` | KEEP / no persistent route ref |
| GET | `questions.qc.show` | `/soal/qc/{question}` | question: Question |
| POST | `questions.qc.mark` | `/soal/qc/{question}/tandai` | question: Question |
| GET | `questions.admin.index` | `/soal` | KEEP / no persistent route ref |
| GET | `questions.admin.create` | `/soal/buat` | KEEP / no persistent route ref |
| POST | `questions.admin.store` | `/soal` | KEEP / no persistent route ref |
| GET | `questions.admin.edit` | `/soal/{question}/edit` | question: Question |
| PUT | `questions.admin.update` | `/soal/{question}` | question: Question |
| POST | `questions.admin.publish` | `/soal/{question}/publish` | question: Question |
| POST | `questions.admin.discard-draft` | `/soal/{question}/discard-draft` | question: Question |
| POST | `questions.admin.archive` | `/soal/{question}/archive` | question: Question |
| POST | `questions.admin.start-revision` | `/soal/{question}/mulai-revisi` | question: Question |
| POST | `questions.admin.media.upload` | `/soal/{question}/media` | question: Question |
| POST | `questions.admin.media.reorder` | `/soal/{question}/media/urut` | question: Question |
| POST | `questions.admin.media.detach` | `/soal/{question}/media/{media}/lepas` | question: Question, media: QuestionVersionMedia |
| POST | `questions.admin.media.metadata` | `/soal/{question}/media/{media}/metadata` | question: Question, media: QuestionVersionMedia |
| GET | `questions.admin.media.preview` | `/soal/{question}/media/{media}/preview` | question: Question, media: QuestionVersionMedia |
| GET | `subjects.admin.index` | `/materi` | KEEP / no persistent route ref |
| POST | `subjects.admin.store` | `/materi` | KEEP / no persistent route ref |
| GET | `subjects.admin.show` | `/materi/{subject}` | subject: Subject |
| PUT | `subjects.admin.update` | `/materi/{subject}` | subject: Subject |
| DELETE | `subjects.admin.destroy` | `/materi/{subject}` | subject: Subject |
| POST | `subjects.admin.topics.store` | `/materi/{subject}/topik` | subject: Subject |
| PUT | `subjects.admin.topics.update` | `/topik/{topic}` | topic: Topic |
| DELETE | `subjects.admin.topics.destroy` | `/topik/{topic}` | topic: Topic |
| GET | `tryouts.admin.index` | `/tryout` | KEEP / no persistent route ref |
| GET | `tryouts.admin.search` | `/tryout/cari-soal` | KEEP / no persistent route ref |
| GET | `tryouts.admin.create` | `/tryout/buat` | KEEP / no persistent route ref |
| POST | `tryouts.admin.store` | `/tryout` | KEEP / no persistent route ref |
| GET | `tryouts.admin.edit` | `/tryout/{package}/edit` | package: TryoutPackage |
| PUT | `tryouts.admin.update` | `/tryout/{package}` | package: TryoutPackage |
| POST | `tryouts.admin.publish` | `/tryout/{package}/publish` | package: TryoutPackage |
| POST | `tryouts.admin.archive` | `/tryout/{package}/archive` | package: TryoutPackage |
