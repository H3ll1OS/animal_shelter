<template>
    <AdminLayout>
        <section class="application-show">
            <header class="page-head">
                <div>
                    <p class="page-kicker">Adoption Review</p>
                    <h1>Application #{{ adoption.id }}</h1>
                </div>
                <div class="head-status">
                    <p class="status-line">Status: <span :class="statusTextClass(adoption.status)">{{ adoption.status }}</span></p>
                    <p class="submitted-line">Submitted: {{ formatLongDate(adoption.created_at) }}</p>
                </div>
            </header>

            <div v-if="isPending" class="decision-panel">
                <div class="decision-copy">
                    <p class="decision-kicker">Decision Needed</p>
                    <p>Approve the application or reject it. Approval makes the ₱500 fee payable.</p>
                </div>
                <div class="decision-actions">
                    <Link
                        :href="`/admin/adoptions/${adoption.id}/approve`"
                        method="post"
                        as="button"
                        class="decision-btn decision-btn-approve"
                        @before="confirmApprove"
                    >
                        <span aria-hidden="true">&#10003;</span> Approve
                    </Link>
                    <Link
                        :href="`/admin/adoptions/${adoption.id}/reject`"
                        method="post"
                        as="button"
                        class="decision-btn decision-btn-reject"
                        @before="confirmReject"
                    >
                        <span aria-hidden="true">&#10005;</span> Reject
                    </Link>
                </div>
            </div>

            <div class="details-grid">
                <article class="panel panel-applicant">
                    <h2>Applicant Details</h2>
                    <dl class="info-list">
                        <div><dt>Name</dt><dd>{{ adoption.applicant_name || adoption.full_name || 'N/A' }}</dd></div>
                        <div><dt>Email</dt><dd class="break">{{ adoption.email || 'N/A' }}</dd></div>
                        <div><dt>Phone</dt><dd>{{ adoption.phone || 'N/A' }}</dd></div>
                        <div><dt>Address</dt><dd>{{ adoption.address || 'N/A' }}</dd></div>
                        <div class="info-docs">
                            <dt>Supporting Documents</dt>
                            <dd>
                                <div v-for="(doc, idx) in documents" :key="idx" class="doc-link-wrap">
                                    <a :href="`/admin/adoptions/${adoption.id}/documents/${idx}`" class="doc-link" target="_blank" rel="noopener">
                                        View / Download {{ documents.length > 1 ? `Document ${idx + 1}` : '' }}
                                    </a>
                                </div>
                                <span v-if="documents.length === 0" class="muted">No document uploaded</span>
                            </dd>
                        </div>
                        <div v-if="adoption.user">
                            <dt>Registered User</dt>
                            <dd>{{ adoption.user.name }}</dd>
                        </div>
                    </dl>
                </article>

                <article class="panel panel-pet">
                    <h2>Pet Applied For</h2>
                    <dl v-if="adoption.pet" class="info-list">
                        <div>
                            <dt>Pet Name</dt>
                            <dd>
                                <Link :href="`/admin/pets/${adoption.pet.id}`" class="pet-link">{{ adoption.pet.name }}</Link>
                            </dd>
                        </div>
                        <div><dt>Species</dt><dd>{{ adoption.pet.species }}</dd></div>
                        <div><dt>Breed</dt><dd>{{ adoption.pet.breed || 'Unknown' }}</dd></div>
                        <div><dt>Age</dt><dd>{{ adoption.pet.age }} years</dd></div>
                    </dl>
                    <p v-else class="muted danger">Pet record not found or was deleted.</p>
                </article>

                <article class="panel panel-answers">
                    <h2>Application Answers</h2>
                    <div class="answer-grid">
                        <div class="answer-card">
                            <dt>Living Situation (Apartment/House/Yard)</dt>
                            <dd>{{ adoption.housing_type || 'No Answer Provided' }}</dd>
                        </div>
                        <div class="answer-card">
                            <dt>Prior Pet Experience</dt>
                            <dd>{{ adoption.pet_experience || 'No Answer Provided' }}</dd>
                        </div>
                        <div class="answer-card">
                            <dt>Reason for Adopting This Pet</dt>
                            <dd>{{ adoption.reason_for_adoption || 'No Answer Provided' }}</dd>
                        </div>
                    </div>
                </article>

                <article v-if="adoption.payment" class="panel panel-payment">
                    <h2>Adoption Fee Payment</h2>
                    <dl class="info-list">
                        <div><dt>Fee</dt><dd>₱{{ Number(adoption.payment.amount).toFixed(2) }} {{ adoption.payment.currency }}</dd></div>
                        <div><dt>Payment status</dt><dd><span class="payment-status" :class="paymentStatusClass(adoption.payment.status)">{{ adoption.payment.status }}</span></dd></div>
                        <div v-if="adoption.payment.latest_submission">
                            <dt>Receipt submitted</dt>
                            <dd>
                                {{ formatLongDate(adoption.payment.latest_submission.submitted_at) }}
                                <a
                                    :href="`/admin/adoption-payment-submissions/${adoption.payment.latest_submission.id}/receipt`"
                                    target="_blank"
                                    rel="noopener"
                                    class="doc-link"
                                >View receipt</a>
                            </dd>
                        </div>
                        <div v-if="adoption.payment.verified_at">
                            <dt>Verified</dt>
                            <dd>{{ formatLongDate(adoption.payment.verified_at) }}<span v-if="adoption.payment.verifier"> by {{ adoption.payment.verifier.name }}</span></dd>
                        </div>
                        <div v-if="adoption.payment.latest_submission?.rejection_reason">
                            <dt>Rejection reason</dt>
                            <dd>{{ adoption.payment.latest_submission.rejection_reason }}</dd>
                        </div>
                    </dl>
                    <div v-if="adoption.payment.status === 'Pending Verification'" class="payment-actions">
                        <Link
                            :href="`/admin/adoptions/${adoption.id}/payment/verify`"
                            method="post"
                            as="button"
                            class="decision-btn decision-btn-approve"
                            @before="confirmPayment"
                        >Verify payment</Link>
                        <button type="button" class="decision-btn decision-btn-reject" @click="rejectPayment">Reject receipt</button>
                    </div>
                </article>
            </div>

            <div class="back-link-wrap">
                <Link href="/admin/adoptions" class="back-link">
                    <svg class="back-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Return to Applications List
                </Link>
            </div>
        </section>
    </AdminLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';

const props = defineProps({
    adoption: {
        type: Object,
        required: true,
    },
});

const isPending = computed(() => props.adoption.status === 'Pending Review' || props.adoption.status === 'Pending');

const documents = computed(() => {
    return Array.from({ length: Number(props.adoption.document_count || 0) }, (_, index) => index);
});

function statusTextClass(status) {
    if (status === 'Pending Review' || status === 'Pending') return 'status-pending';
    if (status === 'Approved') return 'status-approved';
    return 'status-rejected';
}

function formatLongDate(value) {
    if (!value) return 'N/A';
    return new Date(value).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
}

function confirmApprove(visit) {
    if (!window.confirm('Confirm approval? The ₱500 fee will become payable and the pet will be reserved while payment is reviewed.')) {
        visit.cancel();
    }
}

function confirmReject(visit) {
    if (!window.confirm('Confirm rejection? This will mark the application as denied.')) {
        visit.cancel();
    }
}

function confirmPayment(visit) {
    if (!window.confirm('Verify this receipt and finalize the adoption?')) {
        visit.cancel();
    }
}

function rejectPayment() {
    const reason = window.prompt('Enter the reason this receipt is being rejected:');
    if (!reason || !reason.trim()) return;
    if (!window.confirm('Reject this receipt and allow the applicant to submit a corrected one?')) return;

    router.post(`/admin/adoptions/${props.adoption.id}/payment/reject`, {
        rejection_reason: reason.trim(),
    });
}

function paymentStatusClass(status) {
    if (status === 'Verified') return 'payment-status--verified';
    if (status === 'Rejected') return 'payment-status--rejected';
    if (status === 'Pending Verification') return 'payment-status--pending';
    return 'payment-status--unpaid';
}
</script>

<style scoped>
.application-show {
    max-width: 1180px;
    margin: 0 auto;
    padding: 24px;
}

.page-head {
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    background: #ffffff;
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08);
    padding: 20px 22px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
}

.page-kicker {
    margin: 0 0 6px;
    font-size: 0.76rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #64748b;
}

.page-head h1 {
    margin: 0;
    font-size: clamp(1.85rem, 3vw, 2.35rem);
    line-height: 1.1;
    color: #0f172a;
}

.head-status {
    text-align: right;
}

.status-line {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    color: #334155;
}

.status-pending { color: #ca8a04; }
.status-approved { color: #16a34a; }
.status-rejected { color: #dc2626; }

.submitted-line {
    margin: 4px 0 0;
    color: #64748b;
    font-size: 0.86rem;
}

.decision-panel {
    margin-top: 16px;
    border: 1px solid #fed7aa;
    border-radius: 16px;
    background: linear-gradient(135deg, #fff7ed 0%, #ffffff 48%, #ffedd5 100%);
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.decision-kicker {
    margin: 0;
    color: #c2410c;
    font-size: 0.76rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.decision-copy p:last-child {
    margin: 3px 0 0;
    font-size: 1.1rem;
    color: #0f172a;
    font-weight: 700;
}

.decision-actions {
    display: flex;
    gap: 10px;
}

.decision-btn {
    min-height: 40px;
    border-radius: 999px;
    padding: 0 16px;
    border: 0;
    color: #fff;
    font-size: 0.92rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

.decision-btn-approve {
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
}

.decision-btn-reject {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
}

.details-grid {
    margin-top: 16px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.panel {
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: #ffffff;
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.06);
    padding: 18px;
}

.panel h2 {
    margin: 0 0 14px;
    font-size: 1.5rem;
    line-height: 1.15;
    color: #0f172a;
}

.panel-applicant,
.panel-pet {
    min-height: 320px;
}

.panel-answers {
    grid-column: 1 / -1;
}

.panel-payment {
    grid-column: 1 / -1;
}

.payment-status {
    display: inline-flex;
    border-radius: 999px;
    padding: 4px 10px;
    font-size: 0.82rem;
    font-weight: 800;
}

.payment-status--verified { background: #dcfce7; color: #166534; }
.payment-status--rejected { background: #fee2e2; color: #991b1b; }
.payment-status--pending { background: #fef3c7; color: #92400e; }
.payment-status--unpaid { background: #e2e8f0; color: #334155; }

.payment-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 16px;
}

.info-list {
    margin: 0;
    display: grid;
    gap: 10px;
}

.info-list div {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 11px;
    border: 1px solid #e2e8f0;
    border-radius: 11px;
    background: #f8fafc;
}

.info-list dt {
    color: #475569;
    font-weight: 700;
}

.info-list dd {
    margin: 0;
    text-align: right;
    color: #0f172a;
    font-weight: 700;
}

.info-list .break {
    overflow-wrap: anywhere;
}

.info-docs {
    align-items: flex-start;
}

.info-docs dd {
    text-align: right;
}

.doc-link-wrap + .doc-link-wrap {
    margin-top: 4px;
}

.doc-link {
    color: #2563eb;
    font-weight: 700;
    text-decoration: none;
}

.doc-link:hover {
    text-decoration: underline;
}

.muted {
    color: #64748b;
    font-weight: 600;
}

.danger {
    color: #dc2626;
}

.pet-link {
    color: #0f766e;
    text-decoration: none;
}

.pet-link:hover {
    text-decoration: underline;
}

.answer-grid {
    display: grid;
    gap: 10px;
}

.answer-card {
    border: 1px solid #e2e8f0;
    border-radius: 11px;
    background: #f8fafc;
    padding: 11px 12px;
}

.answer-card dt {
    color: #334155;
    font-weight: 700;
}

.answer-card dd {
    margin: 5px 0 0;
    color: #0f172a;
}

.back-link-wrap {
    margin-top: 18px;
    display: flex;
    justify-content: center;
}

.back-link {
    color: #475569;
    text-decoration: none;
    font-weight: 700;
    font-size: 1.05rem;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.back-link:hover {
    color: #0f172a;
}

.back-icon {
    width: 18px;
    height: 18px;
}

@media (max-width: 1080px) {
    .details-grid {
        grid-template-columns: 1fr;
    }

    .panel-applicant,
    .panel-pet {
        min-height: 0;
    }
}

@media (max-width: 760px) {
    .application-show {
        padding: 16px;
    }

    .page-head {
        flex-direction: column;
    }

    .head-status {
        text-align: left;
    }

    .decision-panel {
        flex-direction: column;
        align-items: flex-start;
    }

    .decision-actions {
        width: 100%;
        flex-direction: column;
    }

    .decision-btn {
        width: 100%;
        justify-content: center;
    }

    .info-list div {
        flex-direction: column;
        align-items: flex-start;
    }

    .info-list dd,
    .info-docs dd {
        text-align: left;
    }
}
</style>
