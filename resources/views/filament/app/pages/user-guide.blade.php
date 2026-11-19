<x-filament-panels::page>
    <div x-data="{ 
        activeTab: 'all',
        activeImage: null
    }" class="space-y-6">

        <!-- Header Banner with explicit inline gradient -->
        <div class="relative overflow-hidden rounded-2xl p-6 md:p-8 shadow-xl"
             style="background: linear-gradient(135deg, #1d4ed8 0%, #4338ca 50%, #6d28d9 100%); color: #ffffff;">
            <div class="relative z-10 max-w-3xl space-y-3">
                <div class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold"
                     style="background-color: rgba(255, 255, 255, 0.2); color: #ffffff; backdrop-filter: blur(8px);">
                    <x-heroicon-o-sparkles class="h-4 w-4 text-amber-300" />
                    <span>{{ __('AssetCore Help Center') }}</span>
                </div>
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight" style="color: #ffffff !important;">
                    {{ __('HƯỚNG DẪN SỬ DỤNG HỆ THỐNG QUẢN LÝ TÀI SẢN (ASSETCORE)') }}
                </h1>
                <p class="text-sm md:text-base leading-relaxed" style="color: #e0e7ff !important;">
                    {{ __('Trang web giúp cán bộ nhân viên quản lý danh sách tài sản/thiết bị cá nhân được công ty cấp phát, ký biên bản bàn giao, theo dõi phiếu sửa chữa và đăng ký nhận vật tư tiêu hao.') }}
                </p>
            </div>
            <!-- Decorative BG circles -->
            <div class="absolute -right-10 -bottom-10 h-64 w-64 rounded-full pointer-events-none"
                 style="background-color: rgba(255, 255, 255, 0.1); filter: blur(40px);"></div>
        </div>

        <!-- Quick Jump Navigation Pills -->
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 dark:border-gray-800 pb-3">
            <button @click="activeTab = 'all'" 
                :style="activeTab === 'all' ? 'background-color: #2563eb; color: #ffffff;' : 'background-color: #f1f5f9; color: #334155;'"
                class="px-4 py-2 text-xs md:text-sm font-semibold rounded-xl transition shadow-sm">
                {{ __('Tất cả') }}
            </button>
            <button @click="activeTab = 'login'" 
                :style="activeTab === 'login' ? 'background-color: #2563eb; color: #ffffff;' : 'background-color: #f1f5f9; color: #334155;'"
                class="px-4 py-2 text-xs md:text-sm font-semibold rounded-xl transition flex items-center gap-1.5 shadow-sm">
                <x-heroicon-o-key class="w-4 h-4"/>
                {{ __('1. Đăng nhập') }}
            </button>
            <button @click="activeTab = 'dashboard'" 
                :style="activeTab === 'dashboard' ? 'background-color: #2563eb; color: #ffffff;' : 'background-color: #f1f5f9; color: #334155;'"
                class="px-4 py-2 text-xs md:text-sm font-semibold rounded-xl transition flex items-center gap-1.5 shadow-sm">
                <x-heroicon-o-home class="w-4 h-4"/>
                {{ __('2. Bảng điều khiển') }}
            </button>
            <button @click="activeTab = 'assets'" 
                :style="activeTab === 'assets' ? 'background-color: #2563eb; color: #ffffff;' : 'background-color: #f1f5f9; color: #334155;'"
                class="px-4 py-2 text-xs md:text-sm font-semibold rounded-xl transition flex items-center gap-1.5 shadow-sm">
                <x-heroicon-o-computer-desktop class="w-4 h-4"/>
                {{ __('3. Tài sản đang cầm') }}
            </button>
            <button @click="activeTab = 'handovers'" 
                :style="activeTab === 'handovers' ? 'background-color: #2563eb; color: #ffffff;' : 'background-color: #f1f5f9; color: #334155;'"
                class="px-4 py-2 text-xs md:text-sm font-semibold rounded-xl transition flex items-center gap-1.5 shadow-sm">
                <x-heroicon-o-document-check class="w-4 h-4"/>
                {{ __('4. Biên bản bàn giao') }}
            </button>
            <button @click="activeTab = 'tickets'" 
                :style="activeTab === 'tickets' ? 'background-color: #2563eb; color: #ffffff;' : 'background-color: #f1f5f9; color: #334155;'"
                class="px-4 py-2 text-xs md:text-sm font-semibold rounded-xl transition flex items-center gap-1.5 shadow-sm">
                <x-heroicon-o-wrench-screwdriver class="w-4 h-4"/>
                {{ __('5. Phiếu hỗ trợ kỹ thuật') }}
            </button>
            <button @click="activeTab = 'supplies'" 
                :style="activeTab === 'supplies' ? 'background-color: #2563eb; color: #ffffff;' : 'background-color: #f1f5f9; color: #334155;'"
                class="px-4 py-2 text-xs md:text-sm font-semibold rounded-xl transition flex items-center gap-1.5 shadow-sm">
                <x-heroicon-o-shopping-bag class="w-4 h-4"/>
                {{ __('6. Yêu cầu vật tư') }}
            </button>
        </div>

        <!-- Section 1: Đăng nhập -->
        <div x-show="activeTab === 'all' || activeTab === 'login'" class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm space-y-4">
            <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-800 pb-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl font-bold"
                     style="background-color: #eff6ff; color: #2563eb;">
                    I
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('ĐĂNG NHẬP HỆ THỐNG') }}</h2>
                    <p class="text-xs text-gray-500">{{ __('Cách truy cập và đăng nhập bằng tài khoản Domain công ty') }}</p>
                </div>
            </div>

            <div class="space-y-3 text-sm text-gray-800 dark:text-gray-200">
                <div class="flex items-start gap-2">
                    <x-heroicon-m-check-circle class="w-5 h-5 shrink-0 mt-0.5" style="color: #16a34a;"/>
                    <span><strong>{{ __('Địa chỉ truy cập:') }}</strong> <code class="px-2 py-0.5 rounded font-mono text-xs font-bold" style="background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">http://assetcore.its/user/login</code></span>
                </div>
                <div class="flex items-start gap-2">
                    <x-heroicon-m-check-circle class="w-5 h-5 shrink-0 mt-0.5" style="color: #16a34a;"/>
                    <span>{{ __('Đăng nhập bằng tài khoản Domain công ty (Mật khẩu dùng chung với tài khoản đăng nhập máy tính hàng ngày).') }}</span>
                </div>
            </div>

            <div class="pt-2">
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image1.png') }}'">
                    <img src="{{ asset('images/guide/image1.png') }}" alt="{{ __('Giao diện đăng nhập') }}" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                    <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                        <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                        <span>{{ __('Phóng to sắc nét') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 2: Dashboard -->
        <div x-show="activeTab === 'all' || activeTab === 'dashboard'" class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm space-y-4">
            <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-800 pb-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl font-bold"
                     style="background-color: #eef2ff; color: #4f46e5;">
                    II
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('BẢNG ĐIỀU KHIỂN (DASHBOARD)') }}</h2>
                    <p class="text-xs text-gray-500">{{ __('Tổng quan trạng thái thiết bị và yêu cầu của bạn') }}</p>
                </div>
            </div>

            <div class="space-y-3 text-sm text-gray-800 dark:text-gray-200">
                <div class="flex items-start gap-2">
                    <x-heroicon-m-check-circle class="w-5 h-5 shrink-0 mt-0.5" style="color: #4f46e5;"/>
                    <span>{{ __('Xem nhanh tổng số tài sản đang sử dụng, số lượng biên bản bàn giao đang chờ xác nhận, và các yêu cầu cấp phát vật tư đang chờ duyệt.') }}</span>
                </div>
            </div>

            <div class="pt-2">
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image2.png') }}'">
                    <img src="{{ asset('images/guide/image2.png') }}" alt="{{ __('Bảng điều khiển') }}" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                    <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                        <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                        <span>{{ __('Phóng to sắc nét') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3: Tài sản đang cầm (Assets in Use) -->
        <div x-show="activeTab === 'all' || activeTab === 'assets'" class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm space-y-4">
            <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-800 pb-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl font-bold"
                     style="background-color: #f3e8ff; color: #7c3aed;">
                    III
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('QUẢN LÝ TÀI SẢN ĐANG CẦM (ASSETS IN USE)') }}</h2>
                    <p class="text-xs text-gray-500">{{ __('Danh sách thiết bị công ty đã cấp phát cho bạn') }}</p>
                </div>
            </div>

            <div class="space-y-2 text-sm text-gray-800 dark:text-gray-200">
                <p>{{ __('Hiển thị đầy đủ danh sách máy tính, thiết bị ngoại vi, phần mềm... bạn đang chịu trách nhiệm quản lý.') }}</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2">
                    <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                        <span class="font-bold block mb-1" style="color: #2563eb;">🔍 View</span>
                        <span class="text-xs text-gray-600 dark:text-gray-400">{{ __('Xem chi tiết mã tài sản, cấu hình phần cứng, lịch sử bàn giao.') }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                        <span class="font-bold block mb-1" style="color: #4f46e5;">🔄 Transfer Asset</span>
                        <span class="text-xs text-gray-600 dark:text-gray-400">{{ __('Đăng ký luân chuyển thiết bị sang cho đồng nghiệp khác.') }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                        <span class="font-bold block mb-1" style="color: #e11d48;">↩️ Return Asset</span>
                        <span class="text-xs text-gray-600 dark:text-gray-400">{{ __('Đăng ký trả lại thiết bị cho kho quản lý IT.') }}</span>
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image3.png') }}'">
                    <img src="{{ asset('images/guide/image3.png') }}" alt="{{ __('Tài sản đang cầm') }}" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                    <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                        <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                        <span>{{ __('Phóng to sắc nét') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 4: Biên bản bàn giao (My Handovers) -->
        <div x-show="activeTab === 'all' || activeTab === 'handovers'" class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm space-y-4">
            <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-800 pb-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl font-bold"
                     style="background-color: #ecfdf5; color: #059669;">
                    IV
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('BIÊN BẢN BÀN GIAO (MY HANDOVERS)') }}</h2>
                    <p class="text-xs text-gray-500">{{ __('Xác nhận và ký biên bản bàn giao điện tử') }}</p>
                </div>
            </div>

            <div class="space-y-2 text-sm text-gray-800 dark:text-gray-200">
                <div class="flex items-start gap-2">
                    <x-heroicon-m-check-circle class="w-5 h-5 shrink-0 mt-0.5" style="color: #059669;"/>
                    <span><strong>{{ __('Ký xác nhận online:') }}</strong> {{ __('Thực hiện vẽ hoặc tải ảnh chữ ký trực tiếp trên hệ thống khi nhận/bàn giao thiết bị.') }}</span>
                </div>
                <div class="flex items-start gap-2">
                    <x-heroicon-m-check-circle class="w-5 h-5 shrink-0 mt-0.5" style="color: #059669;"/>
                    <span><strong>{{ __('Export PDF (Official):') }}</strong> {{ __('Tải file PDF biên bản bàn giao chính thức có đầy đủ chữ ký của các bên liên quan.') }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image4.png') }}'">
                    <img src="{{ asset('images/guide/image4.png') }}" alt="{{ __('Danh sách biên bản bàn giao') }}" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                    <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                        <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                        <span>{{ __('Phóng to sắc nét') }}</span>
                    </div>
                </div>
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image5.png') }}'">
                    <img src="{{ asset('images/guide/image5.png') }}" alt="{{ __('Cửa sổ ký xác nhận') }}" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                    <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                        <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                        <span>{{ __('Phóng to sắc nét') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 5: Support Tickets -->
        <div x-show="activeTab === 'all' || activeTab === 'tickets'" class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm space-y-4">
            <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-800 pb-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl font-bold"
                     style="background-color: #fffbeb; color: #d97706;">
                    V
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('PHIẾU HỖ TRỢ KỸ THUẬT (SUPPORT TICKETS)') }}</h2>
                    <p class="text-xs text-gray-500">{{ __('Theo dõi quá trình IT xử lý sự cố, sửa chữa, nâng cấp thiết bị') }}</p>
                </div>
            </div>

            <div class="space-y-2 text-sm text-gray-800 dark:text-gray-200">
                <div class="flex items-start gap-2">
                    <x-heroicon-m-check-circle class="w-5 h-5 shrink-0 mt-0.5" style="color: #d97706;"/>
                    <span>{{ __('Khi bộ phận IT tiến hành kiểm tra, bảo trì, thay thế linh kiện hoặc sửa chữa máy móc của bạn, phiếu hỗ trợ kỹ thuật sẽ được cập nhật minh bạch tại đây.') }}</span>
                </div>
            </div>

            <div class="pt-2">
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image6.png') }}'">
                    <img src="{{ asset('images/guide/image6.png') }}" alt="{{ __('Phiếu hỗ trợ kỹ thuật') }}" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                    <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                        <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                        <span>{{ __('Phóng to sắc nét') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 6: Supply Requests -->
        <div x-show="activeTab === 'all' || activeTab === 'supplies'" class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm space-y-6">
            <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-800 pb-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl font-bold"
                     style="background-color: #f0f9ff; color: #0284c7;">
                    VI
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('YÊU CẦU CẤP PHÁT VẬT TƯ (SUPPLY REQUESTS)') }}</h2>
                    <p class="text-xs text-gray-500">{{ __('Hướng dẫn 4 bước đăng ký cấp phát vật tư tiêu hao (chuột, bàn phím, mực in...)') }}</p>
                </div>
            </div>

            <!-- Steps Grid -->
            <div class="space-y-6">
                <!-- Step 1 -->
                <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/40 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold" style="background-color: #0284c7; color: #ffffff;">Bước 1</span>
                        <h3 class="font-bold text-sm text-gray-900 dark:text-white">{{ __('Tạo mới yêu cầu') }}</h3>
                    </div>
                    <p class="text-xs text-gray-700 dark:text-gray-300">{{ __('Truy cập mục "Supply Requests" và nhấn nút "New Supply Request" ở góc trên bên phải.') }}</p>
                    <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image7.png') }}'">
                        <img src="{{ asset('images/guide/image7.png') }}" alt="Bước 1" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                        <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                            <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                            <span>{{ __('Phóng to sắc nét') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/40 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold" style="background-color: #0284c7; color: #ffffff;">Bước 2</span>
                        <h3 class="font-bold text-sm text-gray-900 dark:text-white">{{ __('Chọn danh mục vật tư (Category)') }}</h3>
                    </div>
                    <p class="text-xs text-gray-700 dark:text-gray-300">{{ __('Chọn nhóm vật tư cần đăng ký (ví dụ: Chuột/Bàn phím, Dây cáp, Mực in...) rồi bấm "Next".') }}</p>
                    <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image8.png') }}'">
                        <img src="{{ asset('images/guide/image8.png') }}" alt="Bước 2" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                        <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                            <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                            <span>{{ __('Phóng to sắc nét') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/40 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold" style="background-color: #0284c7; color: #ffffff;">Bước 3</span>
                        <h3 class="font-bold text-sm text-gray-900 dark:text-white">{{ __('Chọn loại vật tư & nhập số lượng') }}</h3>
                    </div>
                    <p class="text-xs text-gray-700 dark:text-gray-300">{{ __('Chọn tên vật tư cụ thể và số lượng tương ứng cần nhận -> Nhấn "Next".') }}</p>
                    <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image9.png') }}'">
                        <img src="{{ asset('images/guide/image9.png') }}" alt="Bước 3" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                        <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                            <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                            <span>{{ __('Phóng to sắc nét') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/40 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold" style="background-color: #0284c7; color: #ffffff;">Bước 4</span>
                        <h3 class="font-bold text-sm text-gray-900 dark:text-white">{{ __('Xác nhận & Gửi yêu cầu') }}</h3>
                    </div>
                    <p class="text-xs text-gray-700 dark:text-gray-300">{{ __('Kiểm tra lại thông tin, nhập ghi chú lý do cấp phát (nếu có) -> Bấm nút "Create" để gửi phiếu yêu cầu.') }}</p>
                    <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-1 cursor-pointer transition shadow-sm hover:shadow-md" @click="activeImage = '{{ asset('images/guide/image10.png') }}'">
                        <img src="{{ asset('images/guide/image10.png') }}" alt="Bước 4" class="w-full h-auto rounded-lg transition duration-200 group-hover:opacity-95" />
                        <div class="absolute bottom-3 right-3 flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold shadow-md backdrop-blur-md" style="background-color: rgba(15, 23, 42, 0.85); color: #ffffff;">
                            <x-heroicon-o-magnifying-glass-plus class="w-4 h-4 text-blue-400" />
                            <span>{{ __('Phóng to sắc nét') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 7: Support Info -->
        <div class="rounded-2xl p-6 shadow-lg space-y-3"
             style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff;">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl"
                     style="background-color: rgba(59, 130, 246, 0.2); color: #60a5fa;">
                    <x-heroicon-o-phone class="w-5 h-5"/>
                </div>
                <div>
                    <h3 class="text-base font-bold" style="color: #ffffff !important;">{{ __('THÔNG TIN HỖ TRỢ IT') }}</h3>
                    <p class="text-xs text-gray-400">{{ __('Giải đáp thắc mắc & hỗ trợ kỹ thuật') }}</p>
                </div>
            </div>
            <p class="text-sm leading-relaxed" style="color: #cbd5e1 !important;">
                {{ __('Mọi thắc mắc hoặc sự cố về tài khoản, phần mềm, thiết bị... vui lòng liên hệ Bộ phận IT (IS Department) để được hỗ trợ kịp thời.') }}
            </p>
        </div>

        <!-- Image Lightbox Modal (Alpine.js) -->
        <div x-show="activeImage" 
            x-transition.opacity 
            @keydown.escape.window="activeImage = null"
            class="fixed inset-0 z-50 flex items-center justify-center p-2 md:p-6 backdrop-blur-md"
            style="background-color: rgba(0, 0, 0, 0.85); display: none;">
            
            <div class="relative max-w-7xl w-full bg-white dark:bg-gray-900 rounded-2xl overflow-hidden shadow-2xl p-3 border border-gray-700" 
                 @click.away="activeImage = null">
                <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-2 mb-2 px-2">
                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                        <x-heroicon-o-sparkles class="w-4 h-4 text-blue-500"/>
                        {{ __('Hình ảnh minh họa sắc nét (Bấm ESC hoặc icon X để đóng)') }}
                    </span>
                    <button @click="activeImage = null" class="p-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-red-500 hover:text-white transition">
                        <x-heroicon-o-x-mark class="w-5 h-5"/>
                    </button>
                </div>
                <div class="p-1 flex items-center justify-center max-h-[85vh] overflow-auto bg-gray-950 rounded-xl">
                    <img :src="activeImage" class="max-w-full max-h-[80vh] w-auto h-auto object-contain rounded-lg shadow-2xl" />
                </div>
            </div>
        </div>

    </div>
</x-filament-panels::page>
