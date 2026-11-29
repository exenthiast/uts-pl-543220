<script setup>
import { computed } from 'vue';

const props = defineProps({
  loans: {
    type: Array,
    default: () => [],
  },
  loading: Boolean,
  returningLoanId: {
    type: Number,
    default: null,
  },
});

defineEmits(['return-loan']);

const activeCount = computed(() =>
  props.loans.filter((loan) => loan.returned_at === null).length
);

const formatDate = (isoString) => {
  if (!isoString) return '-';
  return new Date(isoString).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  });
};
</script>

<template>
  <section class="loan-section">
    <div class="section-header">
      <div>
        <h2>Peminjaman Buku Saya</h2>
        <p>Maksimal 3 buku aktif bersamaan. Kembalikan buku untuk menambah kuota pinjaman.</p>
      </div>
      <span
        class="badge"
        :class="activeCount >= 3 ? 'badge-danger' : 'badge-success'"
      >
        {{ activeCount }} / 3 Pinjaman Aktif
      </span>
    </div>

    <div class="table-card">
      <div v-if="loading" class="table-loading">
        Memuat riwayat peminjaman dari RESTful API...
      </div>

      <div v-else-if="loans.length === 0" class="table-empty">
        <p class="empty-title">Belum ada peminjaman buku</p>
        <p class="empty-desc">Klik tombol "Pinjam" pada tabel inventaris buku di atas untuk meminjam buku.</p>
      </div>

      <div v-else class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width: 34%;">Buku</th>
              <th style="width: 22%;">Waktu Pinjam</th>
              <th style="width: 22%;">Waktu Kembali</th>
              <th style="width: 10%; text-align: center;">Status</th>
              <th style="width: 12%; text-align: right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="loan in loans" :key="loan.id">
              <td>
                <div class="book-main">
                  <span class="book-title">{{ loan.book?.title || `Buku #${loan.book_id}` }}</span>
                  <span class="book-author">oleh {{ loan.book?.author || '-' }}</span>
                </div>
              </td>
              <td>{{ formatDate(loan.borrowed_at) }}</td>
              <td>{{ formatDate(loan.returned_at) }}</td>
              <td style="text-align: center;">
                <span
                  class="badge"
                  :class="loan.returned_at ? 'badge-success' : 'badge-warning'"
                >
                  {{ loan.returned_at ? 'Dikembalikan' : 'Aktif' }}
                </span>
              </td>
              <td style="text-align: right;">
                <button
                  v-if="!loan.returned_at"
                  class="btn-secondary btn-xs"
                  :disabled="returningLoanId === loan.id"
                  @click="$emit('return-loan', loan.id)"
                >
                  {{ returningLoanId === loan.id ? 'Memproses...' : 'Kembalikan' }}
                </button>
                <span v-else class="done-label">Selesai</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>

<style scoped>
.loan-section {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.section-header h2 {
  margin-bottom: 0.2rem;
}

.section-header p {
  font-size: 0.85rem;
}

.table-card {
  background-color: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  overflow: hidden;
}

.table-loading, .table-empty {
  padding: 2.5rem 1.5rem;
  text-align: center;
  color: var(--color-ink-muted);
}

.empty-title {
  font-size: 0.95rem;
  font-weight: 600;
  color: var(--color-ink);
  margin-bottom: 0.25rem;
}

.empty-desc {
  font-size: 0.85rem;
}

.table-responsive {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.data-table thead {
  background-color: var(--color-surface-hover);
  border-bottom: 1px solid var(--color-border);
}

.data-table th {
  padding: 0.8rem 1.25rem;
  font-size: 0.78rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--color-ink-muted);
}

.data-table td {
  padding: 0.9rem 1.25rem;
  border-bottom: 1px solid var(--color-border);
  vertical-align: middle;
  font-size: 0.88rem;
}

.data-table tbody tr:last-child td {
  border-bottom: none;
}

.book-main {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.book-title {
  font-size: 0.92rem;
  font-weight: 600;
  color: var(--color-ink);
}

.book-author {
  font-size: 0.8rem;
  color: var(--color-ink-muted);
}

.badge-warning {
  background-color: #fef3c7;
  color: #92400e;
  border: 1px solid #fde68a;
}

.btn-xs {
  padding: 0.3rem 0.65rem;
  font-size: 0.78rem;
}

.done-label {
  font-size: 0.78rem;
  color: var(--color-ink-subtle);
}
</style>
