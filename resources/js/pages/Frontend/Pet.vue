<template>
    <AppLayout>
        <div class="page-wrap">
            <div class="shell">
                <div class="topbar">
                    <div class="crumb">
                        <Link href="/adopt">Adopt</Link> / <span>{{ pet.name }}</span>
                    </div>
                    <div class="chiprow">
                        <span class="chip"><span class="dot"></span> {{ pet.species }}</span>
                        <span class="chip chip-muted"><span class="dot"></span> {{ pet.breed || 'Mixed Breed' }}</span>
                        <span class="chip chip-muted"><span class="dot"></span> Age: {{ pet.age || 'N/A' }}</span>
                    </div>
                </div>

                <div class="grid" :class="{ 'grid--success': flashSuccess }">
                    <div class="adopt-card form-card">
                        <div class="form-hero">
                            <div class="kicker">Adoption application</div>
                            <h2>Apply for {{ pet.name }}</h2>
                            <p>We'll review your request and contact you for next steps.</p>
                        </div>

                        <form @submit.prevent="submitApplication" enctype="multipart/form-data">
                            <div class="section">
                                <h4>About You</h4>
                                <p class="hint">We'll use this to stay in touch about your application.</p>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="field-label mb-1">Full Name <span class="req">*</span></label>
                                        <input v-model="form.full_name" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="field-label mb-1">Email Address <span class="req">*</span></label>
                                        <input v-model="form.email" type="email" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="field-label mb-1">Phone Number <span class="req">*</span></label>
                                        <input v-model="form.phone" type="tel" class="form-control" placeholder="e.g., 09xxxxxxxxx" required>
                                    </div>
                                </div>
                            </div>

                            <div class="section">
                                <h4>Your Home & Fit</h4>
                                <p class="hint">Optional, but it helps us understand your lifestyle and experience.</p>

                                <label class="field-label mb-1">Why do you want to adopt {{ pet.name }}?</label>
                                <textarea v-model="form.message" class="form-control" rows="4" placeholder="Tell us about your home, routine, and any experience with pets."></textarea>
                            </div>

                            <div class="section">
                                <h4>Required Document</h4>
                                <p class="hint">Upload PDF/JPG/PNG (max 5MB).</p>

                                <div class="row g-3">
                                    <div class="col-lg-8">
                                        <label class="drop-zone supporting-document-upload" for="adoption-supporting-documents">
                                            <span class="field-label mb-2">Supporting Document <span class="req">*</span></span>
                                            <input
                                                id="adoption-supporting-documents"
                                                @change="handleFileUpload"
                                                type="file"
                                                name="documents[]"
                                                accept=".pdf,.jpg,.jpeg,.png"
                                                multiple
                                                required
                                            >
                                            <span class="supporting-document-hint">
                                                {{ form.documents.length ? form.documents.map((file) => file.name).join(', ') : 'Click anywhere here to choose your file(s).' }}
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="actions">
                                <div v-if="formErrors.length" class="alert alert-danger mb-3" role="alert">
                                    <strong>Please correct the following before submitting:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li v-for="error in formErrors" :key="error.field">{{ error.message }}</li>
                                    </ul>
                                </div>
                                <div v-if="flashSuccess" class="application-success mb-3" role="status" aria-live="polite">
                                    <span class="application-success-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="m6 12.5 4 4L18.5 8" />
                                        </svg>
                                    </span>
                                    <div class="application-success-copy">
                                        <h3>Application submitted</h3>
                                        <p>We’ve received your application for {{ pet.name }}. Our shelter team will review it and contact you with next steps.</p>
                                        <span>Submission does not guarantee approval.</span>
                                    </div>
                                </div>
                                <div v-if="flashError" class="alert alert-danger mb-3">
                                    {{ flashError }}
                                </div>
                                <div v-if="!$page.props.auth?.user" class="alert alert-info mb-3">Please log in to submit your application.</div>
                                <div v-if="!$page.props.auth?.user" class="adoption-login-wrap">
                                    <Link href="/login" class="accent-btn d-inline-flex justify-content-center align-items-center">
                                        Log In to Apply
                                    </Link>
                                </div>
                                <button v-else-if="!flashSuccess" type="submit" class="accent-btn d-inline-flex justify-content-center align-items-center" :disabled="form.processing">
                                    {{ form.processing ? 'Submitting...' : 'Submit Application' }}
                                </button>
                                <Link v-else href="/account/adoptions" class="accent-btn d-inline-flex justify-content-center align-items-center">
                                    View My Applications
                                </Link>
                                <div v-if="!flashSuccess" class="text-center mt-3 text-muted note-text">
                                    Submitting doesn't guarantee adoption — we'll follow up after review.
                                </div>
                            </div>
                        </form>
                    </div>

                    <aside v-if="!flashSuccess" class="pet-card">
                        <div class="pet-media">
                            <img :src="petImage(pet.image_path)" :alt="pet.name">
                            <div class="pet-badge" :class="{ 'warn': pet.status !== 'Available' }">
                                <span class="dot"></span>
                                <span>{{ pet.status || 'Available' }}</span>
                            </div>
                        </div>

                        <div class="pet-body">
                            <h3>About {{ pet.name }}</h3>
                            <p>{{ pet.description || 'No detailed description available yet. Contact the shelter for more information.' }}</p>

                            <div class="facts">
                                <div class="fact"><div class="k">Gender</div><div class="v">{{ pet.gender || 'N/A' }}</div></div>
                                <div class="fact"><div class="k">Age</div><div class="v">{{ pet.age || 'Unknown' }}</div></div>
                                <div class="fact"><div class="k">Weight</div><div class="v">{{ pet.weight || 'N/A' }}</div></div>
                                <div class="fact"><div class="k">Location</div><div class="v">{{ pet.location || 'Main Shelter' }}</div></div>
                                <div class="fact"><div class="k">Fee</div><div class="v">{{ pet.adoption_fee ? '₱' + Number(pet.adoption_fee).toLocaleString() : 'None' }}</div></div>
                                <div class="fact"><div class="k">Breed</div><div class="v">{{ pet.breed || 'Mixed Breed' }}</div></div>
                            </div>

                            <div class="trust">
                                <span><i></i> Reviewed by shelter staff</span>
                                <span><i></i> Safe adoption process</span>
                                <span><i></i> Follow-up support</span>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { getClientPersonalDetails } from '@/utils/clientPersonalDetails';

const props = defineProps({
    pet: {
        type: Object,
        required: true
    }
});

const page = usePage();
const personalDetails = computed(() => getClientPersonalDetails(page.props.auth?.user));
const form = useForm({
    full_name: personalDetails.value.fullName,
    email: personalDetails.value.email,
    phone: personalDetails.value.phone,
    message: '',
    documents: []
});

watch(() => page.props.auth?.user?.id, () => {
    const nextDetails = getClientPersonalDetails(page.props.auth?.user);
    form.full_name = nextDetails.fullName;
    form.email = nextDetails.email;
    form.phone = nextDetails.phone;
});

const flashSuccess = computed(() => page.props.flash?.success || null);
const flashError = computed(() => page.props.flash?.error || null);
const formErrors = computed(() => Object.entries(form.errors).map(([field, message]) => ({ field, message })));

const petImage = (path) =>
    !path ? '' : /^https?:\/\//.test(path) ? path : `/storage/${path}`;

function handleFileUpload(event) {
    form.documents = Array.from(event.target.files || []);
}

function submitApplication() {
    form.post(`/adopt/${props.pet.id}`, {
        forceFormData: true,
        preserveScroll: true
    });
}
</script>

<style scoped>
.grid.grid--success {
    grid-template-columns: minmax(0, 740px);
    justify-content: center;
}

.actions {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.actions > .mb-3,
.actions > .mt-3,
.actions > .adoption-login-wrap {
    margin: 0 !important;
}

.supporting-document-upload {
    display: block;
    cursor: pointer;
}

.supporting-document-upload input {
    display: block;
    width: 100%;
    margin-top: 0.75rem;
    cursor: pointer;
}

.supporting-document-upload:focus-within {
    outline: 3px solid rgba(249, 115, 22, 0.25);
    outline-offset: 3px;
}

.supporting-document-hint {
    display: block;
    margin-top: 0.65rem;
    color: #64748b;
    font-size: 0.9rem;
    overflow-wrap: anywhere;
}

.application-success {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1.15rem 1.25rem;
    border: 1px solid #a7d8bd;
    border-radius: 14px;
    background: linear-gradient(135deg, #f1fbf5, #e8f6ee);
    color: #184d35;
}

.application-success-icon {
    display: grid;
    flex: 0 0 2.4rem;
    width: 2.4rem;
    height: 2.4rem;
    place-items: center;
    border-radius: 50%;
    background: #d3efdf;
    color: #167044;
}

.application-success-icon svg {
    width: 1.35rem;
    height: 1.35rem;
    stroke: currentColor;
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.application-success-copy h3 {
    margin: 0 0 0.3rem;
    color: #155d39;
    font-size: 1.05rem;
    font-weight: 800;
}

.application-success-copy p {
    margin: 0;
    color: #315c45;
    line-height: 1.5;
}

.application-success-copy > span {
    display: block;
    margin-top: 0.45rem;
    color: #557462;
    font-size: 0.85rem;
}
</style>
