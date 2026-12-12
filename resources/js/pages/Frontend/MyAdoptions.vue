<template>
    <AppLayout>
        <section class="my-adoptions-page">
            <div class="page-shell">
                <header class="page-head">
                    <div>
                        <p class="page-kicker">My Account</p>
                        <h1>My Adoption Requests</h1>
                        <p class="page-copy">
                            Track every request you submitted and see whether it is still pending, approved, or rejected.
                        </p>
                    </div>
                    <Link href="/adopt" class="browse-link">Browse Pets</Link>
                </header>

                <div v-if="flash.success || flash.error" class="flash-message" :class="{ 'flash-message--error': flash.error }" role="status">
                    {{ flash.success || flash.error }}
                </div>

                <div v-if="adoptions.length" class="requests-grid">
                    <article v-for="adoption in adoptions" :key="adoption.id" class="request-card">
                        <div class="request-top">
                            <div class="request-pet">
                                <img :src="petImage(adoption.pet?.image_path)" :alt="adoption.pet?.name || 'Pet image'">
                            </div>
                            <div class="request-head-copy">
                                <p class="request-label">Request #{{ adoption.id }}</p>
                                <h2>{{ adoption.pet?.name || 'Pet record unavailable' }}</h2>
                                <p class="request-meta">
                                    {{ adoption.pet?.species || 'Unknown species' }}
                                    <span v-if="adoption.pet?.breed">• {{ adoption.pet.breed }}</span>
                                </p>
                            </div>
                            <span class="status-pill" :class="statusClass(adoption.status)">
                                {{ adoption.status }}
                            </span>
                        </div>

                        <div class="request-body">
                            <div class="info-row">
                                <span class="info-label">Submitted</span>
                                <span class="info-value">{{ formatDate(adoption.created_at) }}</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Updated</span>
                                <span class="info-value">{{ formatDate(adoption.updated_at) }}</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Contact Email</span>
                                <span class="info-value break">{{ adoption.email }}</span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Phone</span>
                                <span class="info-value">{{ adoption.phone || 'N/A' }}</span>
                            </div>
                        </div>

                        <div v-if="adoption.document_count" class="request-documents">
                            <div class="documents-heading">
                                <span class="info-label">Supporting documents</span>
                                <span class="document-count">{{ adoption.document_count }} file{{ adoption.document_count === 1 ? '' : 's' }}</span>
                            </div>
                            <div class="document-list">
                                <a
                                    v-for="index in adoption.document_count"
                                    :key="index"
                                    :href="`/account/adoptions/${adoption.id}/documents/${index - 1}`"
                                    class="document-link"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <path d="M7 3.75h6.5L19 9.2v11.05H7a2 2 0 0 1-2-2V5.75a2 2 0 0 1 2-2Z" />
                                        <path d="M13 4v5.5h5.5M9 14h6M9 17h6" />
                                    </svg>
                                    <span>Document {{ index }}</span>
                                    <span class="document-link-action">Open</span>
                                </a>
                            </div>
                        </div>

                        <div class="decision-note" :class="statusClass(adoption.status)">
                            <template v-if="isApproved(adoption.status)">
                                Your adoption request has been approved. Pay the adoption fee below before the adoption can be finalized.
                            </template>
                            <template v-else-if="isRejected(adoption.status)">
                                Your adoption request was rejected. You can still browse other pets and submit a new request.
                            </template>
                            <template v-else>
                                Your request is still under review. The shelter has not made a final decision yet.
                            </template>
                        </div>

                        <section v-if="adoption.payment" class="payment-card">
                            <header class="payment-heading">
                                <div>
                                    <p class="payment-eyebrow">Payment details</p>
                                    <h3>Adoption fee</h3>
                                </div>
                                <div class="payment-amount">₱{{ Number(adoption.payment.amount).toFixed(2) }} <span>{{ adoption.payment.currency }}</span></div>
                                <span class="payment-status" :class="paymentStatusClass(adoption.payment.status)">
                                    {{ adoption.payment.status }}
                                </span>
                            </header>

                            <div v-if="adoption.payment.status === 'Unpaid' || adoption.payment.status === 'Rejected'" class="payment-how-to">
                                <div v-if="paymentMethod.account_name && paymentMethod.account_number" class="payment-destination">
                                    <span class="payment-destination-icon" aria-hidden="true">G</span>
                                    <div class="payment-destination-details">
                                        <span class="payment-destination-label">Pay via {{ paymentMethod.name }}</span>
                                        <strong>{{ paymentMethod.account_name }}</strong>
                                        <span class="payment-number-label">GCash mobile number</span>
                                        <code>{{ paymentMethod.account_number }}</code>
                                    </div>
                                </div>
                                <div v-else class="payment-destination-missing" role="status">
                                    Official GCash payment details are not configured. Please contact the shelter before sending money. Receipt submission is unavailable until the details are set.
                                </div>

                                <div class="payment-reference">
                                    <span>Payment reference</span>
                                    <strong>Adoption application #{{ adoption.id }}</strong>
                                    <small>Include this reference in the GCash message or notes, if available.</small>
                                </div>

                                <div class="payment-instructions">
                                    <h4>How to pay</h4>
                                    <ol>
                                        <li v-for="(instruction, index) in paymentInstructions" :key="index">{{ instruction }}</li>
                                    </ol>
                                </div>
                            </div>

                            <div v-if="adoption.payment.latest_submission" class="receipt-result">
                                <div class="receipt-result-heading">
                                    <div>
                                        <h4>Latest receipt</h4>
                                        <p>Submitted {{ formatDateTime(adoption.payment.latest_submission.submitted_at) }}</p>
                                    </div>
                                    <a
                                        :href="`/account/adoption-payment-submissions/${adoption.payment.latest_submission.id}/receipt`"
                                        class="receipt-open"
                                        target="_blank"
                                        rel="noopener"
                                    >View receipt</a>
                                </div>
                                <p v-if="adoption.payment.latest_submission.verified_at" class="receipt-verified">
                                    Verified {{ formatDateTime(adoption.payment.latest_submission.verified_at) }}
                                </p>
                                <div v-if="adoption.payment.latest_submission.rejection_reason" class="rejection-reason" role="alert">
                                    <strong>Receipt rejected:</strong> {{ adoption.payment.latest_submission.rejection_reason }}
                                </div>
                            </div>

                            <div v-if="adoption.payment.status === 'Pending Verification'" class="payment-help">
                                <span class="help-indicator" aria-hidden="true"></span>
                                <p>Your receipt is being reviewed. You can’t submit another receipt until the review is complete.</p>
                            </div>
                            <form
                                v-else-if="(adoption.payment.status === 'Unpaid' || adoption.payment.status === 'Rejected') && paymentMethod.account_name && paymentMethod.account_number"
                                class="receipt-form"
                                @submit.prevent="submitReceipt(adoption.id)"
                            >
                                <div class="receipt-form-heading">
                                    <h4>{{ adoption.payment.status === 'Rejected' ? 'Upload a corrected receipt' : 'Submit your receipt' }}</h4>
                                    <p>Accepted formats: JPG, PNG, or PDF. Maximum size: 5 MB.</p>
                                </div>
                                <label :for="`receipt-${adoption.id}`" class="receipt-upload">
                                    <span class="receipt-upload-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5" />
                                            <path d="M5 14.5v4A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5v-4" />
                                        </svg>
                                    </span>
                                    <span class="receipt-upload-copy">
                                        <strong>Choose a receipt file</strong>
                                        <small>Browse your device to attach proof of payment</small>
                                    </span>
                                    <span class="receipt-browse">Browse files</span>
                                </label>
                                <input
                                    :id="`receipt-${adoption.id}`"
                                    class="receipt-input"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                    required
                                    @change="setReceipt(adoption.id, $event)"
                                >
                                <p v-if="receiptForms[adoption.id]?.receipt" class="selected-receipt">
                                    Selected: <strong>{{ receiptForms[adoption.id].receipt.name }}</strong>
                                </p>
                                <p v-if="receiptForms[adoption.id]?.errors.receipt" class="form-error">{{ receiptForms[adoption.id].errors.receipt }}</p>
                                <button type="submit" :disabled="receiptForms[adoption.id]?.processing">
                                    {{ receiptForms[adoption.id]?.processing ? 'Submitting…' : 'Submit receipt' }}
                                </button>
                            </form>
                            <div v-else-if="adoption.payment.status === 'Verified'" class="payment-help payment-help--verified">
                                <span class="help-indicator" aria-hidden="true"></span>
                                <p>Your payment has been verified. The adoption can now proceed to finalization.</p>
                            </div>
                        </section>

                        <div v-if="adoption.message" class="request-message">
                            <p class="message-label">Your message</p>
                            <p>{{ adoption.message }}</p>
                        </div>
                    </article>
                </div>

                <div v-else class="empty-state">
                    <h2>No adoption requests yet</h2>
                    <p>You have not submitted any adoption applications. Start by browsing available pets.</p>
                    <Link href="/adopt" class="empty-cta">View Available Pets</Link>
                </div>
            </div>
        </section>
    </AppLayout>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

const props = defineProps({
    adoptions: {
        type: Array,
        default: () => [],
    },
    paymentInstructions: {
        type: Array,
        default: () => [],
    },
    paymentMethod: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const flash = computed(() => page.props.flash || {});
const receiptForms = reactive(Object.fromEntries(props.adoptions.map((adoption) => [
    adoption.id,
    useForm({ receipt: null }),
])));

function setReceipt(adoptionId, event) {
    receiptForms[adoptionId].receipt = event.target.files?.[0] || null;
}

function submitReceipt(adoptionId) {
    receiptForms[adoptionId].post(`/account/adoptions/${adoptionId}/payment`, {
        forceFormData: true,
        preserveScroll: true,
    });
}

function isApproved(status) {
    return status === 'Approved';
}

function isRejected(status) {
    return status === 'Rejected';
}

function statusClass(status) {
    if (isApproved(status)) return 'is-approved';
    if (isRejected(status)) return 'is-rejected';
    return 'is-pending';
}

function formatDate(value) {
    if (!value) return 'N/A';

    return new Date(value).toLocaleDateString('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
    });
}

function formatDateTime(value) {
    if (!value) return 'N/A';
    return new Date(value).toLocaleString();
}

function paymentStatusClass(status) {
    return {
        Verified: 'payment-status--verified',
        'Pending Verification': 'payment-status--pending',
        Rejected: 'payment-status--rejected',
        Unpaid: 'payment-status--unpaid',
    }[status] || 'payment-status--unpaid';
}

const petImage = (path) =>
    !path ? '' : /^https?:\/\//.test(path) ? path : `/storage/${path}`;
</script>

<style scoped>
.my-adoptions-page {
    background:
        radial-gradient(circle at top left, rgba(253, 186, 116, 0.24), transparent 30%),
        linear-gradient(180deg, #fffaf5 0%, #fff 40%, #fff8f1 100%);
    min-height: calc(100vh - 84px);
    padding: 38px 16px 60px;
}

.page-shell {
    width: min(100%, 1120px);
    margin: 0 auto;
}

.page-head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 22px;
    padding: 22px 24px;
    border-radius: 24px;
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid rgba(251, 146, 60, 0.18);
    box-shadow: 0 20px 40px rgba(15, 23, 42, 0.07);
}

.page-kicker {
    margin: 0 0 6px;
    font-size: 0.78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #c2410c;
}

.page-head h1 {
    margin: 0;
    font-size: clamp(2rem, 4vw, 3rem);
    line-height: 1.04;
    color: #111827;
}

.page-copy {
    margin: 10px 0 0;
    max-width: 640px;
    font-size: 1rem;
    line-height: 1.6;
    color: #4b5563;
}

.browse-link,
.empty-cta {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    padding: 0 18px;
    border-radius: 999px;
    background: #ea580c;
    color: #fff;
    text-decoration: none;
    font-weight: 800;
    box-shadow: 0 14px 28px rgba(234, 88, 12, 0.22);
}

.flash-message {
    margin-bottom: 16px;
    border: 1px solid #bbf7d0;
    border-radius: 12px;
    padding: 12px 14px;
    background: #f0fdf4;
    color: #166534;
    font-weight: 700;
}

.flash-message--error {
    border-color: #fecaca;
    background: #fef2f2;
    color: #991b1b;
}

.requests-grid {
    display: grid;
    gap: 16px;
}

.request-card {
    padding: 20px;
    border-radius: 20px;
    background: #fff;
    border: 1px solid #e8eaf0;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.055);
}

.request-top {
    display: grid;
    grid-template-columns: 88px minmax(0, 1fr) auto;
    gap: 16px;
    align-items: center;
}

.request-pet img {
    width: 88px;
    height: 88px;
    object-fit: cover;
    border-radius: 18px;
    display: block;
    border: 1px solid #fed7aa;
}

.request-label {
    margin: 0 0 4px;
    font-size: 0.8rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #9a3412;
}

.request-head-copy h2 {
    margin: 0;
    font-size: 1.5rem;
    line-height: 1.1;
    color: #111827;
}

.request-meta {
    margin: 8px 0 0;
    color: #6b7280;
    font-weight: 600;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 34px;
    padding: 0 12px;
    border-radius: 999px;
    font-size: 0.82rem;
    font-weight: 800;
    border: 1px solid transparent;
    white-space: nowrap;
}

.request-body {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px 18px;
    margin-top: 16px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 14px;
    background: #fff7ed;
    border: 1px solid #ffedd5;
}

.info-label {
    color: #9a3412;
    font-weight: 700;
}

.info-value {
    color: #111827;
    font-weight: 700;
    text-align: right;
}

.break {
    overflow-wrap: anywhere;
}

.request-documents {
    display: grid;
    gap: 10px;
    margin-top: 14px;
    padding: 14px;
    border: 1px solid #e7ebf1;
    border-radius: 14px;
    background: #fbfcfe;
}

.documents-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.document-count {
    color: #64748b;
    font-size: 0.78rem;
    font-weight: 700;
}

.document-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.document-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 38px;
    padding: 7px 10px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #fff;
    color: #334155;
    font-size: 0.86rem;
    font-weight: 700;
    text-decoration: none;
    transition: border-color 0.15s ease, background 0.15s ease, color 0.15s ease;
}

.document-link:hover {
    border-color: #fdba74;
    background: #fff7ed;
    color: #9a3412;
}

.document-link svg {
    width: 17px;
    height: 17px;
    flex: 0 0 auto;
    stroke: #c2410c;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.document-link-action {
    color: #c2410c;
    font-size: 0.76rem;
}

.decision-note {
    margin-top: 14px;
    padding: 12px 15px;
    border-radius: 12px;
    font-weight: 700;
    line-height: 1.5;
    border: 1px solid transparent;
}

.request-message {
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid #fed7aa;
}

.message-label {
    margin: 0 0 6px;
    font-size: 0.84rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #9a3412;
    font-weight: 800;
}

.request-message p:last-child {
    margin: 0;
    color: #374151;
    line-height: 1.6;
}

.payment-card {
    margin-top: 16px;
    overflow: hidden;
    border: 1px solid #e5e9f0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.035);
}

.payment-heading {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 17px 19px;
    border-bottom: 1px solid #f0e5dc;
    background: linear-gradient(110deg, #fff8f1, #fff);
}

.payment-eyebrow {
    margin: 0 0 3px;
    color: #c2410c;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.payment-heading h3 {
    margin: 0;
    color: #1f2937;
    font-size: 1.08rem;
    font-weight: 800;
}

.payment-amount {
    margin-left: auto;
    color: #7c2d12;
    font-size: 1.28rem;
    font-weight: 850;
    letter-spacing: -0.02em;
    white-space: nowrap;
}

.payment-amount span {
    color: #64748b;
    font-size: 0.72rem;
    font-weight: 750;
    letter-spacing: 0.04em;
}

.payment-status {
    display: inline-flex;
    align-items: center;
    min-height: 28px;
    margin: 0;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 800;
    white-space: nowrap;
}

.payment-status--verified { background: #dcfce7; color: #166534; }
.payment-status--pending { background: #fef3c7; color: #92400e; }
.payment-status--rejected { background: #fee2e2; color: #991b1b; }
.payment-status--unpaid { background: #e2e8f0; color: #334155; }

.payment-how-to {
    padding-top: 1px;
    border-bottom: 1px solid #eef1f5;
}

.payment-destination {
    display: flex;
    align-items: center;
    gap: 13px;
    margin: 15px 19px 0;
    padding: 14px;
    border: 1px solid #bfdbfe;
    border-radius: 12px;
    background: #f5f9ff;
}

.payment-destination-icon {
    display: grid;
    flex: 0 0 40px;
    width: 40px;
    height: 40px;
    place-items: center;
    border-radius: 11px;
    background: #087bfa;
    color: #fff;
    font-size: 1.3rem;
    font-weight: 850;
}

.payment-destination-details {
    display: grid;
    min-width: 0;
    gap: 3px;
}

.payment-destination-label,
.payment-number-label {
    color: #526075;
    font-size: 0.75rem;
    font-weight: 700;
}

.payment-destination-details strong {
    color: #1e293b;
    font-size: 0.98rem;
}

.payment-destination-details code {
    color: #0758b5;
    font-size: 1.05rem;
    font-weight: 850;
    letter-spacing: 0.035em;
    user-select: all;
}

.payment-destination-missing {
    margin: 15px 19px 0;
    padding: 12px 14px;
    border: 1px solid #fecaca;
    border-radius: 10px;
    background: #fef2f2;
    color: #991b1b;
    font-size: 0.86rem;
    font-weight: 650;
    line-height: 1.5;
}

.payment-reference {
    display: grid;
    gap: 3px;
    margin: 10px 19px 0;
    padding: 11px 14px;
    border: 1px solid #e7ebf1;
    border-radius: 10px;
    background: #fbfcfe;
}

.payment-reference span {
    color: #64748b;
    font-size: 0.73rem;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 0.045em;
}

.payment-reference strong {
    color: #334155;
    font-size: 0.91rem;
}

.payment-reference small {
    color: #64748b;
    font-size: 0.78rem;
    line-height: 1.45;
}

.payment-instructions {
    padding: 15px 19px 17px;
}

.payment-instructions h4,
.receipt-result h4,
.receipt-form-heading h4 {
    margin: 0;
    color: #273449;
    font-size: 0.9rem;
    font-weight: 800;
}

.payment-instructions ol {
    display: grid;
    gap: 9px;
    margin: 12px 0 0;
    padding: 0;
    color: #526075;
    font-size: 0.88rem;
    line-height: 1.5;
    list-style: none;
    counter-reset: payment-step;
}

.payment-instructions li {
    position: relative;
    min-height: 26px;
    padding-left: 35px;
    counter-increment: payment-step;
}

.payment-instructions li::before {
    position: absolute;
    top: 0;
    left: 0;
    display: grid;
    width: 24px;
    height: 24px;
    place-items: center;
    border-radius: 50%;
    background: #fff1e6;
    color: #c2410c;
    content: counter(payment-step);
    font-size: 0.72rem;
    font-weight: 800;
}

.receipt-result {
    margin: 14px 19px;
    padding: 13px 14px;
    border: 1px solid #e7ebf1;
    border-radius: 12px;
    background: #f8fafc;
}

.receipt-result-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.receipt-result-heading p {
    margin: 4px 0 0;
    color: #64748b;
    font-size: 0.82rem;
}

.receipt-open {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 34px;
    padding: 0 11px;
    border: 1px solid #fed7aa;
    border-radius: 8px;
    background: #fff;
    color: #c2410c;
    font-size: 0.8rem;
    font-weight: 750;
    text-decoration: none;
}

.receipt-open:hover {
    background: #fff7ed;
}

.rejection-reason {
    margin-top: 12px;
    border: 1px solid #fecaca;
    border-left: 3px solid #dc2626;
    border-radius: 8px;
    padding: 10px 12px;
    background: #fef2f2;
    color: #991b1b;
    font-size: 0.86rem;
    line-height: 1.5;
}

.receipt-verified {
    margin: 10px 0 0;
    color: #166534;
    font-size: 0.83rem;
    font-weight: 700;
}

.payment-help {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin: 14px 19px 18px;
    padding: 12px 13px;
    border: 1px solid #f3d9a8;
    border-radius: 10px;
    background: #fffbeb;
    color: #854d0e;
}

.payment-help p {
    margin: 0;
    font-size: 0.86rem;
    line-height: 1.5;
}

.payment-help--verified {
    border-color: #bbf7d0;
    background: #f0fdf4;
    color: #166534;
}

.help-indicator {
    flex: 0 0 8px;
    width: 8px;
    height: 8px;
    margin-top: 5px;
    border-radius: 50%;
    background: #d97706;
}

.payment-help--verified .help-indicator {
    background: #16a34a;
}

.receipt-form {
    display: grid;
    gap: 10px;
    margin: 14px 19px 19px;
    padding: 15px;
    border: 1px solid #e7ebf1;
    border-radius: 12px;
    background: #fbfcfe;
}

.receipt-form-heading p {
    margin: 4px 0 0;
    color: #64748b;
    font-size: 0.82rem;
}

.receipt-upload {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 64px;
    padding: 11px 13px;
    border: 1px dashed #cbd5e1;
    border-radius: 10px;
    background: #fff;
    cursor: pointer;
    transition: border-color 0.15s ease, background 0.15s ease;
}

.receipt-upload:hover {
    border-color: #fb923c;
    background: #fffaf5;
}

.receipt-upload-icon {
    display: grid;
    flex: 0 0 36px;
    width: 36px;
    height: 36px;
    place-items: center;
    border-radius: 9px;
    background: #fff1e6;
    color: #c2410c;
}

.receipt-upload-icon svg {
    width: 19px;
    height: 19px;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.receipt-upload-copy {
    display: grid;
    min-width: 0;
    gap: 3px;
}

.receipt-upload-copy strong {
    color: #334155;
    font-size: 0.86rem;
}

.receipt-upload-copy small {
    color: #64748b;
    font-size: 0.76rem;
}

.receipt-browse {
    margin-left: auto;
    color: #c2410c;
    font-size: 0.8rem;
    font-weight: 800;
    white-space: nowrap;
}

.receipt-input {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
}

.receipt-form:focus-within .receipt-upload {
    outline: 3px solid rgba(249, 115, 22, 0.18);
    outline-offset: 2px;
}

.selected-receipt {
    margin: -2px 0 0;
    color: #475569;
    font-size: 0.81rem;
    overflow-wrap: anywhere;
}

.receipt-form button {
    justify-self: start;
    min-height: 39px;
    border: 0;
    border-radius: 9px;
    padding: 0 15px;
    background: #ea580c;
    color: #fff;
    font-weight: 800;
    cursor: pointer;
    transition: background 0.15s ease, transform 0.15s ease;
}

.receipt-form button:hover:not(:disabled) {
    background: #c2410c;
    transform: translateY(-1px);
}

.receipt-form button:disabled {
    opacity: 0.6;
    cursor: wait;
}

.form-error {
    margin: 0;
    color: #b91c1c;
    font-size: 0.88rem;
}

.is-pending {
    background: #fef3c7;
    color: #92400e;
    border-color: #fde68a;
}

.is-approved {
    background: #dcfce7;
    color: #166534;
    border-color: #bbf7d0;
}

.is-rejected {
    background: #fee2e2;
    color: #991b1b;
    border-color: #fecaca;
}

.empty-state {
    padding: 44px 24px;
    text-align: center;
    border-radius: 24px;
    background: #fff;
    border: 1px dashed #fdba74;
    box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
}

.empty-state h2 {
    margin: 0;
    font-size: 1.8rem;
    color: #111827;
}

.empty-state p {
    margin: 10px auto 20px;
    max-width: 520px;
    color: #6b7280;
    line-height: 1.6;
}

@media (max-width: 760px) {
    .page-head {
        flex-direction: column;
        align-items: flex-start;
    }

    .browse-link,
    .empty-cta {
        width: 100%;
    }

    .request-top {
        grid-template-columns: 72px minmax(0, 1fr);
        align-items: center;
    }

    .request-pet img {
        width: 72px;
        height: 72px;
    }

    .request-top .status-pill {
        grid-column: 2;
        justify-self: start;
        margin-top: -6px;
    }

    .request-body {
        grid-template-columns: 1fr;
    }

    .info-row {
        flex-direction: column;
    }

    .info-value {
        text-align: left;
    }

    .payment-heading {
        flex-wrap: wrap;
        gap: 10px;
        padding: 15px;
    }

    .payment-amount {
        margin-left: auto;
    }

    .payment-status {
        margin-left: auto;
    }

    .payment-instructions {
        padding: 14px 15px;
    }

    .payment-destination,
    .payment-reference,
    .payment-destination-missing {
        margin-right: 14px;
        margin-left: 14px;
    }

    .receipt-result,
    .receipt-form,
    .payment-help {
        margin-right: 14px;
        margin-left: 14px;
    }

    .receipt-upload {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .receipt-browse {
        margin-left: 48px;
    }
}
</style>
