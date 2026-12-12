<template>
    <AdminLayout>
        <section class="admin-page-container adoptions-page">
            <header class="adoptions-header">
                <h1>Adoption Applications Queue</h1>
                <p>Review, approve, or reject applications submitted by users.</p>
            </header>

            <div v-if="flash.success || flash.error || flash.warning" class="flash-wrap">
                <div v-if="flash.success" class="flash flash-success" role="alert">
                    <span>{{ flash.success }}</span>
                </div>
                <div v-if="flash.error" class="flash flash-error" role="alert">
                    <span>{{ flash.error }}</span>
                </div>
                <div v-if="flash.warning" class="flash flash-warning" role="alert">
                    <span>{{ flash.warning }}</span>
                </div>
            </div>

            <form class="filters" @submit.prevent="applyFilters">
                <label>
                    Search
                    <input v-model="form.search" type="search" placeholder="Applicant, pet, or payment status">
                </label>
                <label>
                    Payment status
                    <select v-model="form.payment_status">
                        <option value="">All payment statuses</option>
                        <option v-for="status in paymentStatuses" :key="status" :value="status">{{ status }}</option>
                    </select>
                </label>
                <button type="submit" class="filter-button">Search applications</button>
            </form>

            <div class="table-card">
                <div class="table-scroll">
                    <table class="adoptions-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Applicant Name</th>
                                <th>Pet Applied For</th>
                                <th>Documents</th>
                                <th>Date Submitted</th>
                                <th class="text-center">Status</th>
                                <th>Adoption Fee</th>
                                <th>Payment Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="application in applications.data" :key="application.id">
                                <td class="font-semibold text-slate-900">#{{ application.id }}</td>
                                <td class="font-medium text-slate-900">{{ application.applicant_name || application.full_name || 'N/A' }}</td>
                                <td class="text-slate-600">{{ application.pet?.name || 'N/A' }} ({{ application.pet?.species || 'N/A' }})</td>
                                <td>
                                    <div v-if="application.document_count" class="docs-stack">
                                        <a
                                            v-for="idx in application.document_count"
                                            :key="idx"
                                            :href="`/admin/adoptions/${application.id}/documents/${idx - 1}`"
                                            class="doc-link"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            Doc {{ idx + 1 }}
                                        </a>
                                    </div>
                                    <span v-else class="text-slate-400">None</span>
                                </td>
                                <td class="text-slate-500">{{ formatDate(application.created_at) }}</td>
                                <td class="text-center">
                                    <span class="status-pill" :class="statusPillClass(application.status)">
                                        {{ application.status }}
                                    </span>
                                </td>
                                <td>{{ application.payment ? `₱${Number(application.payment.amount).toFixed(2)}` : '—' }}</td>
                                <td>
                                    <span v-if="application.payment" class="status-pill" :class="paymentPillClass(application.payment.status)">
                                        {{ application.payment.status }}
                                    </span>
                                    <span v-else class="text-slate-400">Not generated</span>
                                </td>
                                <td class="text-center">
                                    <div class="action-cell">
                                        <Link :href="`/admin/adoptions/${application.id}`" class="view-link">View</Link>

                                        <template v-if="application.status === 'Pending Review' || application.status === 'Pending'">
                                            <span class="state-pill">Pending</span>
                                        </template>
                                        <template v-else-if="application.status === 'Approved'">
                                            <span class="state-pill state-pill--muted">
                                                {{ application.payment?.status === 'Verified' ? 'Finalized' : application.payment?.status || 'Approved' }}
                                            </span>
                                        </template>
                                        <template v-else>
                                            <span class="state-pill state-pill--muted">{{ application.status }}</span>
                                        </template>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="applications.data.length === 0">
                                <td colspan="9" class="empty-cell">No adoption applications found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <PaginationLinks :links="applications.links" />
                </div>
            </div>
        </section>
    </AdminLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PaginationLinks from '@/components/common/PaginationLinks.vue';

const props = defineProps({
    applications: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', payment_status: '' }),
    },
});

const page = usePage();
const flash = computed(() => page.props.flash || {});
const paymentStatuses = ['Unpaid', 'Pending Verification', 'Verified', 'Rejected'];
const form = useForm({
    search: props.filters.search || '',
    payment_status: props.filters.payment_status || '',
});

function applyFilters() {
    router.get('/admin/adoptions', form.data(), { preserveState: true, preserveScroll: true });
}

function formatDate(value) {
    if (!value) return 'N/A';
    return String(value).slice(0, 10);
}

function statusPillClass(status) {
    if (status === 'Pending Review' || status === 'Pending') return 'bg-yellow-100 text-yellow-800';
    if (status === 'Approved') return 'bg-green-100 text-green-800';
    return 'bg-red-100 text-red-800';
}

function paymentPillClass(status) {
    if (status === 'Verified') return 'bg-green-100 text-green-800';
    if (status === 'Pending Verification') return 'bg-yellow-100 text-yellow-800';
    if (status === 'Rejected') return 'bg-red-100 text-red-800';
    return 'bg-slate-100 text-slate-700';
}
</script>

<style scoped>
.adoptions-page {
    max-width: 1240px;
    display: grid;
    gap: 14px;
}

.adoptions-header h1 {
    margin: 0;
    font-size: 2rem;
    line-height: 1.15;
    font-weight: 800;
    color: #0f172a;
}

.adoptions-header p {
    margin: 8px 0 0;
    font-size: 1.04rem;
    color: #64748b;
}

.flash-wrap {
    display: grid;
    gap: 10px;
}

.flash {
    border-radius: 12px;
    padding: 10px 13px;
    border: 1px solid transparent;
}

.flash-success {
    background: #f0fdf4;
    border-color: #bbf7d0;
    color: #166534;
}

.flash-error {
    background: #fef2f2;
    border-color: #fecaca;
    color: #b91c1c;
}

.flash-warning {
    background: #fffbeb;
    border-color: #fde68a;
    color: #92400e;
}

.filters {
    display: flex;
    align-items: end;
    gap: 12px;
    flex-wrap: wrap;
    padding: 14px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #fff;
}

.filters label {
    display: grid;
    gap: 5px;
    min-width: min(100%, 220px);
    color: #475569;
    font-size: 0.82rem;
    font-weight: 700;
}

.filters input,
.filters select {
    min-height: 38px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 0 10px;
}

.filter-button {
    min-height: 38px;
    border: 0;
    border-radius: 8px;
    padding: 0 14px;
    background: #ea580c;
    color: white;
    font-weight: 700;
    cursor: pointer;
}

.table-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 12px 24px rgba(15, 23, 42, 0.06);
    overflow: hidden;
}

.table-scroll {
    overflow-x: auto;
}

.adoptions-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    min-width: 1120px;
}

.adoptions-table thead {
    background: #f8fafc;
}

.adoptions-table th,
.adoptions-table td {
    padding: 12px 14px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
    vertical-align: top;
}

.adoptions-table th {
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: #64748b;
}

.adoptions-table td {
    font-size: 0.94rem;
    color: #334155;
}

.docs-stack {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.doc-link {
    color: #2563eb;
    text-decoration: none;
    font-weight: 600;
}

.doc-link:hover {
    color: #1d4ed8;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    padding: 0.25rem 0.65rem;
    font-size: 0.78rem;
    font-weight: 700;
}

.action-cell {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    justify-content: center;
}

.view-link {
    min-height: 34px;
    padding: 0 12px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
    background: #fff;
    color: #334155;
    text-decoration: none;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.84rem;
    transition: all 0.18s ease;
}

.view-link:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
    color: #0f172a;
}

.state-pill {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: 0.22rem 0.52rem;
    font-size: 0.74rem;
    font-weight: 700;
    background: #fef3c7;
    color: #92400e;
}

.state-pill--muted {
    background: #e2e8f0;
    color: #475569;
}

.empty-cell {
    text-align: center !important;
    color: #64748b;
    padding: 24px !important;
}

.table-footer {
    padding: 12px 14px;
}
</style>
