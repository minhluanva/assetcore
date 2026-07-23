<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold mb-4">
                Chi Tiết Nhập/Xuất (Bình quân): {{ $this->peripheralTypeName }} - {{ $this->materialName }}
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Tổng nhập</p>
                    <p class="font-medium">{{ number_format($this->totalInboundQty) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Đã xuất</p>
                    <p class="font-medium">{{ number_format($this->totalOutboundQty) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Tồn hiện tại</p>
                    <p class="font-medium">{{ number_format($this->availableQty) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Đơn giá TB (BQ)</p>
                    <p class="font-medium">{{ number_format($this->avgUnitPrice, 0) }} VND</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Giá trị tồn</p>
                    <p class="font-medium">{{ number_format($this->availableValue, 0) }} VND</p>
                </div>
            </div>

            <!-- <div class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                Bảng bên dưới là <span class="font-medium">lịch sử phiếu nhập</span> (không bị trừ số lượng khi xuất).
                Số <span class="font-medium">Đã xuất / Tồn hiện tại</span> được tổng hợp theo <span class="font-medium">bình quân gia quyền</span> ở phần trên.
            </div> -->
            
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>

