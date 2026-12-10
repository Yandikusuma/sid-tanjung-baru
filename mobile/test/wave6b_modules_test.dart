import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sid_tanjung_baru/core/network/api_client.dart';
import 'package:sid_tanjung_baru/core/network/server_config_service.dart';
import 'package:sid_tanjung_baru/core/services/notification_service.dart';
import 'package:sid_tanjung_baru/core/theme/app_colors.dart';
import 'package:sid_tanjung_baru/core/theme/app_theme.dart';
import 'package:sid_tanjung_baru/features/auth/models/user_model.dart';
import 'package:sid_tanjung_baru/features/citizen/models/village_models.dart';
import 'package:sid_tanjung_baru/features/citizen/screens/apbdes_screen.dart';
import 'package:sid_tanjung_baru/features/citizen/screens/surat_qr_fast_print_screen.dart';
import 'package:sid_tanjung_baru/features/rt_kadus/screens/rt_follow_up_screen.dart';

class _RecordingLocalGateway implements LocalNotificationGateway {
  final List<Map<String, dynamic>> shownNotifications =
      <Map<String, dynamic>>[];

  @override
  Future<void> initialize(
    void Function(String? payload) onSelectPayload,
  ) async {}

  @override
  Future<void> requestPermission() async {}

  @override
  Future<void> showHeadsUp({
    required int id,
    required String title,
    required String body,
    String? payload,
  }) async {
    shownNotifications.add(<String, dynamic>{
      'id': id,
      'title': title,
      'body': body,
      'payload': payload,
    });
  }
}

class _StubNotificationApiClient extends ApiClient {
  _StubNotificationApiClient({required super.serverConfig})
      : super(tokenStorage: MemoryTokenStorage());

  final List<Map<String, dynamic>?> capturedQueries =
      <Map<String, dynamic>?>[];
  late ApiEnvelope Function(Map<String, dynamic>? query) handler;

  @override
  Future<ApiEnvelope> get(
    String path, {
    Map<String, dynamic>? queryParameters,
    bool requiresAuth = true,
  }) async {
    capturedQueries.add(queryParameters);
    return handler(queryParameters);
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('1. Media URL Normalization', () {
    test('rewrites 127.0.0.1, localhost, and relative paths to active baseUrl',
        () {
      expect(
        ServerConfigService.rewriteMediaUrl(
          'http://127.0.0.1:8000/media/informasi/1',
          'http://10.0.2.2:8000',
        ),
        'http://10.0.2.2:8000/media/informasi/1',
      );

      expect(
        ServerConfigService.rewriteMediaUrl(
          'http://localhost:8000/api/v1/pengaduan/5/foto-bukti',
          'http://192.168.1.50:8000',
        ),
        'http://192.168.1.50:8000/api/v1/pengaduan/5/foto-bukti',
      );

      expect(
        ServerConfigService.rewriteMediaUrl(
          '/media/informasi/12',
          'http://10.0.2.2:8000/',
        ),
        'http://10.0.2.2:8000/media/informasi/12',
      );
    });
  });

  group('2. Wave 5 API Resource Model Parsing', () {
    test('parses PengajuanSuratModel accurately', () {
      final PengajuanSuratModel model =
          PengajuanSuratModel.fromJson(<String, dynamic>{
        'id': 7,
        'kode_pengajuan': 'REQ-2026-0007',
        'status': 'disetujui',
        'keperluan': 'Persyaratan administrasi perbankan',
        'nomor_surat': '470/007/DS-TB/2026',
        'qr_token': '550e8400-e29b-41d4-a716-446655440000',
        'qr_payload': 'SIDTB:550e8400-e29b-41d4-a716-446655440000',
        'kode_cetak': 'TB-84K92P',
        'pdf_available': true,
        'pdf_url': 'http://127.0.0.1:8000/api/v1/surat/7/pdf',
        'tanggal_terbit': '2026-12-10T09:00:00+07:00',
        'jenis_surat': <String, dynamic>{
          'id': 1,
          'kode': 'SKD',
          'nama': 'Surat Keterangan Domisili',
          'estimasi_hari': 1,
        },
        'lampiran': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 11,
            'nama_syarat': 'Foto KTP',
            'nama_file_asli': 'ktp.jpg',
            'mime_type': 'image/jpeg',
            'ukuran_byte': 124500,
            'url': 'http://127.0.0.1:8000/api/v1/surat/lampiran/11',
          },
        ],
        'riwayat_status': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 21,
            'status_lama': 'menunggu_persetujuan',
            'status_baru': 'disetujui',
            'catatan': 'Disetujui Kepala Desa',
            'aktor_nama': 'Kepala Desa [DATA SIMULASI]',
            'aktor_role': 'kepala_desa',
            'created_at': '2026-12-10T09:00:00+07:00',
          },
        ],
      });

      expect(model.id, 7);
      expect(model.kodePengajuan, 'REQ-2026-0007');
      expect(model.isApproved, isTrue);
      expect(model.jenisSuratKode, 'SKD');
      expect(model.kodeCetak, 'TB-84K92P');
      expect(model.qrPayload, 'SIDTB:550e8400-e29b-41d4-a716-446655440000');
      expect(model.lampiran.length, 1);
      expect(model.lampiran.first.isImage, isTrue);
      expect(model.riwayatStatus.length, 1);
    });

    test('parses PengaduanModel, Apbdes, InformasiPublik, and Notifikasi', () {
      final PengaduanModel pengaduan = PengaduanModel.fromJson(<String, dynamic>{
        'id': 3,
        'kode_pengaduan': 'ADU-2026-0003',
        'kategori': 'infrastruktur',
        'judul': 'Lampu jalan padam [DATA SIMULASI]',
        'deskripsi': 'Lampu PJU di simpang Dusun I padam sejak kemarin.',
        'lokasi': 'Simpang Tiga Dusun I',
        'rt': '001',
        'dusun': 'Dusun I',
        'status': 'selesai',
        'has_foto_awal': true,
        'foto_awal_url': 'http://127.0.0.1:8000/api/v1/pengaduan/3/foto-bukti',
        'pelapor': <String, dynamic>{'id': 5, 'nama': 'Budi Santoso'},
        'petugas_ditugaskan': <String, dynamic>{
          'id': 4,
          'nama': 'Hendra Wijaya',
          'wilayah_dusun': 'Dusun I',
        },
        'tanggapan': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 9,
            'status_tujuan': 'selesai',
            'pesan': 'Lampu sudah diganti baru.',
            'user_nama': 'Hendra Wijaya',
            'user_role': 'rt_kadus',
            'has_foto_penyelesaian': true,
            'foto_penyelesaian_url':
                'http://127.0.0.1:8000/api/v1/pengaduan/tanggapan/9/foto',
          },
        ],
      });
      expect(pengaduan.isCompleted, isTrue);
      expect(pengaduan.petugasWilayahDusun, 'Dusun I');
      expect(pengaduan.latestProofPhotoUrl, contains('/tanggapan/9/foto'));

      final ApbdesResponseModel apbdes =
          ApbdesResponseModel.fromJson(<String, dynamic>{
        'tahun': 2026,
        'tahun_tersedia': <int>[2026, 2025],
        'summary': <String, dynamic>{
          'total_pendapatan_anggaran': 1400000000,
          'total_pendapatan_realisasi': 1100000000,
          'total_belanja_anggaran': 1250000000,
          'total_belanja_realisasi': 850000000,
          'total_pembiayaan_anggaran': 0,
          'total_pembiayaan_realisasi': 0,
          'persentase_realisasi': 68.0,
        },
        'per_bidang': <Map<String, dynamic>>[
          <String, dynamic>{
            'bidang': 'Pelaksanaan Pembangunan Desa',
            'jenis': 'belanja',
            'jumlah_pos': 2,
            'anggaran': 750000000,
            'realisasi': 525000000,
            'persentase': 70.0,
          },
        ],
        'items': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 1,
            'tahun': 2026,
            'jenis': 'belanja',
            'bidang': 'Pelaksanaan Pembangunan Desa',
            'uraian': 'Pengerasan Jalan Usaha Tani [DATA SIMULASI]',
            'anggaran': 450000000,
            'realisasi': 315000000,
            'persentase': 70.0,
            'status_publikasi': 'terbit',
          },
        ],
      });
      expect(apbdes.tahun, 2026);
      expect(apbdes.summary.persentaseRealisasi, 68.0);
      expect(apbdes.perBidang.length, 1);
      expect(apbdes.items.length, 1);

      final InformasiPublikModel info =
          InformasiPublikModel.fromJson(<String, dynamic>{
        'id': 2,
        'judul': 'Musyawarah Desa 2026 [DATA SIMULASI]',
        'slug': 'musyawarah-desa-2026',
        'kategori': 'kegiatan',
        'konten': 'Jadwal Musdes bertempat di Balai Desa Tanjung Baru.',
        'gambar_url': 'http://127.0.0.1:8000/media/informasi/2',
        'status': 'terbit',
        'tanggal_kegiatan': '2026-12-20',
      });
      expect(info.kategoriLabel, 'Kegiatan');
      expect(info.slug, 'musyawarah-desa-2026');

      final NotifikasiModel notif = NotifikasiModel.fromJson(<String, dynamic>{
        'id': 15,
        'judul': 'Surat Disetujui',
        'pesan': 'Surat Anda telah terbit.',
        'tipe': 'surat',
        'referensi_tipe': 'pengajuan_surat',
        'referensi_id': 7,
        'dibaca': false,
      });
      expect(notif.dibaca, isFalse);
      expect(notif.referensiId, 7);
    });
  });

  group('3. SuratQrFastPrintScreen compact viewport check', () {
    testWidgets(
      'renders QrImageView, spaced kode_cetak, and nomor_surat without overflow on 360x640',
      (WidgetTester tester) async {
        tester.view.physicalSize = const Size(360, 640);
        tester.view.devicePixelRatio = 1.0;
        addTearDown(() {
          tester.view.resetPhysicalSize();
          tester.view.resetDevicePixelRatio();
        });

        const PengajuanSuratModel approvedLetter = PengajuanSuratModel(
          id: 7,
          kodePengajuan: 'REQ-2026-0007',
          status: 'disetujui',
          keperluan: 'Keperluan Domisili',
          jenisSuratNama: 'Surat Keterangan Domisili',
          nomorSurat: '470/007/DS-TB/2026',
          qrToken: '550e8400-e29b-41d4-a716-446655440000',
          qrPayload: 'SIDTB:550e8400-e29b-41d4-a716-446655440000',
          kodeCetak: 'TB-84K92P',
          pdfAvailable: true,
          tanggalTerbit: '2026-12-10T09:00:00+07:00',
        );

        await tester.pumpWidget(
          MaterialApp(
            theme: AppTheme.light(),
            home: const SuratQrFastPrintScreen(surat: approvedLetter),
          ),
        );
        await tester.pumpAndSettle();

        expect(find.byType(QrImageView), findsOneWidget);
        expect(find.byKey(const Key('qr_fast_print_code')), findsOneWidget);
        expect(find.text('T B - 8 4 K 9 2 P'), findsOneWidget);
        expect(find.text('470/007/DS-TB/2026'), findsOneWidget);
        expect(tester.takeException(), isNull);
      },
    );
  });

  group('4. ApbdesScreen rendering & contrast compliance', () {
    testWidgets(
      'renders Rupiah totals and #83A65D progress bar with #222A23 text and zero overflow',
      (WidgetTester tester) async {
        tester.view.physicalSize = const Size(360, 640);
        tester.view.devicePixelRatio = 1.0;
        addTearDown(() {
          tester.view.resetPhysicalSize();
          tester.view.resetDevicePixelRatio();
        });

        const ApbdesResponseModel sampleData = ApbdesResponseModel(
          tahun: 2026,
          tahunTersedia: <int>[2026, 2025],
          summary: AnggaranSummaryModel(
            totalPendapatanAnggaran: 1400000000,
            totalPendapatanRealisasi: 1100000000,
            totalBelanjaAnggaran: 1250000000,
            totalBelanjaRealisasi: 850000000,
            totalPembiayaanAnggaran: 0,
            totalPembiayaanRealisasi: 0,
            persentaseRealisasi: 68.0,
          ),
          perBidang: <AnggaranPerBidangModel>[
            AnggaranPerBidangModel(
              bidang: 'Pelaksanaan Pembangunan Desa',
              jenis: 'belanja',
              jumlahPos: 1,
              anggaran: 1250000000,
              realisasi: 850000000,
              persentase: 68.0,
            ),
          ],
          items: <AnggaranDesaItemModel>[
            AnggaranDesaItemModel(
              id: 1,
              tahun: 2026,
              jenis: 'belanja',
              bidang: 'Pelaksanaan Pembangunan Desa',
              uraian: 'Perbaikan Drainase Dusun I [DATA SIMULASI]',
              anggaran: 1250000000,
              realisasi: 850000000,
              persentase: 68.0,
              statusPublikasi: 'terbit',
            ),
          ],
        );

        await tester.pumpWidget(
          MaterialApp(
            theme: AppTheme.light(),
            home: const ApbdesScreen(initialData: sampleData),
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('Rp 1.400.000.000'), findsOneWidget);
        expect(find.text('Rp 1.250.000.000'), findsWidgets);
        expect(find.text('Rp 850.000.000'), findsOneWidget);
        expect(find.text('68,0%'), findsWidgets);
        expect(find.byType(LinearProgressIndicator), findsWidgets);

        // Pastikan teks di atas permukaan #83A65D menggunakan #222A23, bukan putih.
        final Iterable<Text> percentTexts = tester.widgetList<Text>(
          find.text('68,0%'),
        );
        for (final Text widget in percentTexts) {
          expect(widget.style?.color, AppColors.textOnFresh);
          expect(widget.style?.color, isNot(Colors.white));
        }

        expect(tester.takeException(), isNull);
      },
    );
  });

  group('5. RtFollowUpScreen validation rules', () {
    testWidgets(
      'requires isi_tanggapan and mandatory proof photo when Selesai is selected',
      (WidgetTester tester) async {
        tester.view.physicalSize = const Size(412, 915);
        tester.view.devicePixelRatio = 1.0;
        addTearDown(() {
          tester.view.resetPhysicalSize();
          tester.view.resetDevicePixelRatio();
        });

        const PengaduanModel task = PengaduanModel(
          id: 9,
          kodePengaduan: 'ADU-2026-0009',
          kategori: 'infrastruktur',
          judul: 'Drainase tersumbat [DATA SIMULASI]',
          deskripsi: 'Air meluap saat hujan deras.',
          lokasi: 'Dusun I RT 001',
          status: 'didisposisikan',
        );

        await tester.pumpWidget(
          MaterialApp(
            theme: AppTheme.light(),
            home: const RtFollowUpScreen(pengaduan: task),
          ),
        );
        await tester.pumpAndSettle();

        // Pilih status Selesai
        await tester.tap(find.byKey(const Key('rt_status_selesai')));
        await tester.pumpAndSettle();

        // Submit tanpa isi_tanggapan dan tanpa foto bukti
        final Finder submitBtn =
            find.byKey(const Key('rt_followup_submit_button'));
        await tester.dragUntilVisible(
          submitBtn,
          find.byType(ListView),
          const Offset(0, -200),
        );
        await tester.pumpAndSettle();
        await tester.tap(submitBtn);
        await tester.pumpAndSettle();

        expect(
          find.text('Catatan tindak lanjut lapangan wajib diisi.'),
          findsOneWidget,
        );
        expect(find.byKey(const Key('rt_photo_error_banner')), findsOneWidget);

        // Isi catatan valid, tetap tanpa foto bukti -> foto tetap wajib untuk Selesai
        await tester.enterText(
          find.byKey(const Key('rt_tanggapan_field')),
          'Drainase telah dibersihkan bersama warga.',
        );
        await tester.dragUntilVisible(
          submitBtn,
          find.byType(ListView),
          const Offset(0, -200),
        );
        await tester.pumpAndSettle();
        await tester.tap(submitBtn);
        await tester.pumpAndSettle();

        expect(
          find.text('Catatan tindak lanjut lapangan wajib diisi.'),
          findsNothing,
        );
        expect(find.byKey(const Key('rt_photo_error_banner')), findsOneWidget);
      },
    );
  });

  group('6. NotificationProvider incremental polling', () {
    setUp(() {
      SharedPreferences.setMockInitialValues(<String, Object>{});
    });

    test(
      'seeds cursor without banner spam on initial load and fires heads-up only for newer after_id items',
      () async {
        final ServerConfigService serverConfig = ServerConfigService();
        await serverConfig.init();
        final _StubNotificationApiClient stubApi =
            _StubNotificationApiClient(serverConfig: serverConfig);
        final _RecordingLocalGateway gateway = _RecordingLocalGateway();

        final NotificationProvider provider = NotificationProvider(
          apiClient: stubApi,
          serverConfig: serverConfig,
          localGateway: gateway,
        );

        const UserModel citizen = UserModel(
          id: 42,
          nama: 'Warga Uji [DATA SIMULASI]',
          email: 'warga@test.local',
          role: 'masyarakat',
          statusAkun: 'aktif',
        );

        // Respons 1: initial load (2 notifikasi historis, latest_id = 10)
        stubApi.handler = (_) => const ApiEnvelope(
              success: true,
              message: 'OK',
              data: <String, dynamic>{
                'items': <Map<String, dynamic>>[
                  <String, dynamic>{
                    'id': 10,
                    'judul': 'Notif Lama 10',
                    'pesan': 'Historis 10',
                    'tipe': 'surat',
                    'referensi_tipe': 'pengajuan_surat',
                    'referensi_id': 1,
                    'dibaca': false,
                  },
                  <String, dynamic>{
                    'id': 9,
                    'judul': 'Notif Lama 9',
                    'pesan': 'Historis 9',
                    'tipe': 'surat',
                    'referensi_tipe': 'pengajuan_surat',
                    'referensi_id': 1,
                    'dibaca': true,
                  },
                ],
                'unread_count': 1,
                'latest_id': 10,
              },
            );

        await provider.startForUser(
          citizen,
          requestOsPermission: false,
          startTimer: false,
        );

        expect(provider.lastSeenId, 10);
        expect(provider.items.length, 2);
        expect(provider.unreadCount, 1);
        // Historis tidak boleh memicu heads-up banner spam.
        expect(gateway.shownNotifications, isEmpty);

        // Respons 2: polling incremental mengembalikan item baru id=11
        stubApi.handler = (query) {
          expect(query?['after_id'], 10);
          return const ApiEnvelope(
            success: true,
            message: 'OK',
            data: <String, dynamic>{
              'items': <Map<String, dynamic>>[
                <String, dynamic>{
                  'id': 11,
                  'judul': 'Surat Anda Disetujui',
                  'pesan': 'Nomor surat 470/011/DS-TB/2026 siap diunduh.',
                  'tipe': 'surat',
                  'referensi_tipe': 'pengajuan_surat',
                  'referensi_id': 7,
                  'dibaca': false,
                },
              ],
              'unread_count': 2,
              'latest_id': 11,
            },
          );
        };

        final int firstPollCount = await provider.pollIncremental();
        expect(firstPollCount, 1);
        expect(provider.lastSeenId, 11);
        expect(provider.unreadCount, 2);
        expect(provider.items.first.id, 11);
        expect(gateway.shownNotifications.length, 1);
        expect(
          gateway.shownNotifications.first['title'],
          'Surat Anda Disetujui',
        );

        // Respons 3: polling berikutnya tanpa item baru tidak memicu duplikat
        stubApi.handler = (query) {
          expect(query?['after_id'], 11);
          return const ApiEnvelope(
            success: true,
            message: 'OK',
            data: <String, dynamic>{
              'items': <Map<String, dynamic>>[],
              'unread_count': 2,
              'latest_id': 11,
            },
          );
        };

        final int secondPollCount = await provider.pollIncremental();
        expect(secondPollCount, 0);
        expect(gateway.shownNotifications.length, 1);
      },
    );
  });
}
