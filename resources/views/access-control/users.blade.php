<x-layouts::app title="Data Guru & Akun">
    <div class="space-y-4">
        <x-ui.card title="Daftar Akun Guru & Staf" subtitle="Pengguna dapat masuk dengan Email, NUPTK, atau NIK serta memegang multi-peran" icon="badge">
            <x-slot:actions>
                <x-ui.button :href="route('users.export', $search !== '' ? ['q' => $search] : [])" variant="secondary" size="sm" outline icon="download">
                    Export Excel
                </x-ui.button>
                <x-ui.button variant="secondary" size="sm" outline icon="upload" onclick="document.getElementById('modal-import-pengguna').showModal()">
                    Import Excel
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-pengguna').showModal()">
                    Tambah Pengguna
                </x-ui.button>
            </x-slot:actions>

            <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-end gap-2">
                @if (($perPage ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE)
                    <x-ui.input type="hidden" name="per_page" :value="$perPage" />
                @endif
                <div class="w-full max-w-xs">
                    <x-ui.input label="Cari Guru / Staf" name="q" :value="$search" placeholder="Nama, email, NUPTK, atau NIK..." />
                </div>
                <x-ui.button type="submit" variant="neutral" size="sm" icon="search">Cari</x-ui.button>
                @if ($search !== '')
                    <x-ui.button :href="route('users.index', ($perPage ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE ? ['per_page' => $perPage] : [])" variant="ghost" size="sm">Reset</x-ui.button>
                @endif
            </form>

            <x-ui.pagination :paginator="$users" position="top" />

            <x-ui.table zebra>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>NUPTK</th>
                        <th>NIK</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Kata Sandi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $account)
                        <tr>
                            <td class="font-medium">
                                <div>{{ $account->name }}</div>
                                @if ($account->isLockedSuperAdmin())
                                    <div class="mt-1">
                                        <x-ui.badge variant="warning" size="xs">Super Admin Tunggal (Terkunci)</x-ui.badge>
                                    </div>
                                @endif
                            </td>
                            <td class="text-xs">{{ $account->email }}</td>
                            <td class="font-mono text-xs">{{ $account->nuptk ?? '—' }}</td>
                            <td class="font-mono text-xs">{{ $account->nik ?? '—' }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($account->roles as $role)
                                        <x-ui.badge variant="primary" size="xs">{{ $role->name }}</x-ui.badge>
                                    @empty
                                        <x-ui.badge variant="neutral" size="xs">Tanpa Peran</x-ui.badge>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                @if ($account->is_active)
                                    <x-ui.badge variant="success" size="xs">Aktif</x-ui.badge>
                                @else
                                    <x-ui.badge variant="error" size="xs">Nonaktif</x-ui.badge>
                                @endif
                            </td>
                            <td>
                                @if ($account->isLockedSuperAdmin())
                                    <x-ui.badge variant="neutral" size="xs">Terkunci</x-ui.badge>
                                @else
                                    <div
                                        x-data="{
                                            revealUrl: '{{ route('users.password.reveal', $account) }}',
                                            revealed: false,
                                            loading: false,
                                            passwordText: '',
                                            statusNote: '',
                                            async toggle() {
                                                if (this.revealed) {
                                                    this.revealed = false;
                                                    return;
                                                }
                                                if (this.passwordText !== '') {
                                                    this.revealed = true;
                                                    return;
                                                }
                                                this.loading = true;
                                                this.statusNote = '';
                                                try {
                                                    const response = await fetch(this.revealUrl, {
                                                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                                                    });
                                                    const payload = await response.json();
                                                    if (response.ok && payload.status === 'ok') {
                                                        this.passwordText = payload.password;
                                                        this.revealed = true;
                                                    } else {
                                                        this.statusNote = payload.message || 'Belum tersedia';
                                                    }
                                                } catch (e) {
                                                    this.statusNote = 'Gagal memuat sandi';
                                                } finally {
                                                    this.loading = false;
                                                }
                                            }
                                        }"
                                        class="flex items-center gap-1.5"
                                    >
                                        <span
                                            class="font-mono text-xs tabular-nums text-base-content/80"
                                            x-text="revealed ? passwordText : '••••••••'"
                                        >••••••••</span>
                                        <x-ui.button
                                            type="button"
                                            variant="ghost"
                                            size="xs"
                                            class="btn-square h-6 w-6 min-h-0 px-0 text-primary"
                                            x-on:click="toggle()"
                                            x-bind:disabled="loading"
                                            x-bind:title="revealed ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                            x-bind:aria-label="revealed ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                        >
                                            <span x-show="!revealed"><x-ui.icon name="eye" class="h-3.5 w-3.5" /></span>
                                            <span x-cloak x-show="revealed"><x-ui.icon name="eye_off" class="h-3.5 w-3.5" /></span>
                                        </x-ui.button>
                                        <span x-cloak x-show="statusNote !== ''" class="max-w-36 text-[11px] text-warning" x-text="statusNote"></span>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <x-ui.dropdown id="aksi-pengguna-{{ $account->id }}" label="Aksi">
                                    <li>
                                        <a href="{{ route('users.show', $account) }}">Lihat Detail</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('users.edit', $account) }}">Ubah Data</a>
                                    </li>

                                    @if ($account->id !== auth()->id() && ! $account->isLockedSuperAdmin())
                                        <li>
                                            <form method="POST" action="{{ route('users.toggle-status', $account) }}" class="block p-0">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button
                                                    type="submit"
                                                    variant="ghost"
                                                    size="xs"
                                                    class="w-full justify-start font-normal {{ $account->is_active ? 'text-error' : 'text-success' }}"
                                                >
                                                    {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </x-ui.button>
                                            </form>
                                        </li>
                                        <li>
                                            <form
                                                method="POST"
                                                action="{{ route('users.destroy', $account) }}"
                                                data-confirm="Hapus akun {{ $account->name }} secara permanen? Hanya akun tanpa penugasan akademik yang dapat dihapus."
                                                data-confirm-title="Hapus Akun Pengguna"
                                                data-confirm-label="Ya, Hapus Akun"
                                                class="block p-0"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button
                                                    type="submit"
                                                    variant="ghost"
                                                    size="xs"
                                                    class="w-full justify-start font-normal text-error"
                                                >
                                                    Hapus Akun
                                                </x-ui.button>
                                            </form>
                                        </li>
                                    @endif
                                </x-ui.dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-xs text-base-content/60">Tidak ada akun pengguna yang cocok dengan pencarian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            <x-ui.pagination :paginator="$users" />
        </x-ui.card>

        <x-ui.modal
            id="modal-tambah-pengguna"
            title="Tambah Akun Guru / Staf"
        >
            <form method="POST" action="{{ route('users.store') }}" class="space-y-3">
                @csrf
                <x-ui.input type="hidden" name="_form" value="create" />

                <x-ui.input label="Nama Lengkap" name="name" :value="old('name')" placeholder="Contoh: Ustadz Ahmad Fulan" required />
                <x-ui.input label="Alamat Email" name="email" type="email" :value="old('email')" placeholder="Wajib diisi untuk reset sandi" required />

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="NUPTK (Opsional)" name="nuptk" :value="old('nuptk')" placeholder="Kosongkan jika belum punya" />
                    <x-ui.input label="NIK (Opsional)" name="nik" :value="old('nik')" placeholder="16 digit NIK" />
                </div>

                <x-ui.alert variant="info">
                    Jika kolom kata sandi dikosongkan, kata sandi bawaan akun baru otomatis disetel menjadi <strong>{{ $defaultPassword }}</strong>. Penugasan mapel, wali kelas, dan admin diatur lewat menu masing-masing.
                </x-ui.alert>

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="Kata Sandi (Opsional)" name="password" type="password" placeholder="Kosongkan untuk sandi bawaan" />
                    <x-ui.input label="Konfirmasi Kata Sandi" name="password_confirmation" type="password" placeholder="Ulangi jika mengisi sandi khusus" />
                </div>

                <x-ui.checkbox
                    name="is_active"
                    value="1"
                    label="Akun langsung aktif"
                    :checked="old('_form') === 'create' ? (bool) old('is_active') : true"
                />

                <div class="modal-action mt-2 border-t border-base-300 pt-3">
                    <x-ui.button variant="ghost" onclick="document.getElementById('modal-tambah-pengguna').close()">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Akun</x-ui.button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal id="modal-import-pengguna" title="Import Akun Guru & Staf via Excel">
            <form method="POST" action="{{ route('users.import') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-ui.alert variant="info">
                    Unduh template Excel resmi terlebih dahulu agar format kolom dan peran sesuai. Kata sandi akun baru otomatis disetel menjadi <strong>{{ $defaultPassword }}</strong>.
                </x-ui.alert>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-box border border-base-300 bg-base-200/40 p-3">
                    <span class="text-xs text-base-content/80">1. Unduh template bergaris (.xlsx) terlebih dahulu:</span>
                    <x-ui.button :href="route('users.template')" variant="secondary" size="xs" outline>
                        Download Template Excel
                    </x-ui.button>
                </div>

                <x-ui.input label="2. Unggah File Excel (.xlsx / .csv)" name="excel_file" type="file" accept=".xlsx,.csv" required />

                <div class="modal-action mt-2 border-t border-base-300 pt-3">
                    <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-import-pengguna').close()">Tutup</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Mulai Import Excel</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
        @if ($errors->any() && old('_form') === 'create')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    document.getElementById('modal-tambah-pengguna')?.showModal();
                });
            </script>
        @endif
    </div>
</x-layouts::app>
