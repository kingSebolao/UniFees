@extends('layouts.app')

@section('title', 'Payment Plan Agreement')
@section('page-title', 'University of Botswana - Tuition Fee Payment Plan')

@section('sidebar')
<div class="nav-section">
    <div class="nav-section-title">My Account</div>
    <a href="{{ route('student.dashboard') }}" class="nav-link">
        <i class="fas fa-chart-pie"></i><span>Dashboard</span>
    </a>
    <a href="{{ route('student.payment-plan.index') }}" class="nav-link">
        <i class="fas fa-calendar-check"></i><span>Payment Plans</span>
    </a>
</div>
<div class="nav-section">
    <div class="nav-section-title">Communication</div>
    <a href="{{ route('student.messages') }}" class="nav-link">
        <i class="fas fa-comments"></i><span>Messages</span>
    </a>
</div>
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="contract">
        <h1 style="font-size: 1.8rem; font-weight: 700; color: var(--primary); text-align: center; margin-bottom: 20px;">
            UNIVERSITY OF BOTSWANA
        </h1>
        <h2 style="font-size: 1.2rem; font-weight: 600; text-align: center; margin-bottom: 30px;">
            TUITION FEE PAYMENT PLAN AGREEMENT
        </h2>

        {{-- Show payment plan info if this is an existing plan --}}
        @if(isset($plan) && $plan && $plan->plan_reference)
            <div class="alert alert-info mb-4">
                <i class="fas fa-info-circle"></i>
                <strong>Payment Plan Reference:</strong> {{ $plan->plan_reference }}
                <br>
                <strong>Status:</strong> 
                @php
                    $totalPaid = $plan->payments()->where('status', 'confirmed')->sum('amount');
                    $remainingBalance = $plan->total_fees - $totalPaid;
                @endphp
                @if($remainingBalance <= 0)
                    <span class="badge badge-success">Fully Paid</span>
                @elseif($totalPaid > 0)
                    <span class="badge badge-warning">Partial Payment - Balance: P {{ number_format($remainingBalance, 2) }}</span>
                @else
                    <span class="badge badge-primary">Active - No Payments Yet</span>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ isset($plan) && $plan && $plan->plan_reference ? '#' : route('student.payment-plan.store') }}" id="paymentPlanForm">
            @csrf
            @if(!isset($plan) || !$plan || !$plan->plan_reference)
                <input type="hidden" name="installments" value="1">
                <input type="hidden" name="deposit_amount" value="{{ $totalFees }}">
                <input type="hidden" name="installment_amount" value="{{ $totalFees }}">
            @endif

            <!-- Section 1: Personal Details -->
            <div class="section" style="padding: 20px; background: #f9f9f9; border-radius: 8px; margin-bottom: 20px;">
                <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--primary);">1. PERSONAL DETAILS</h3>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; color: #5f6368;">Full Name</label>
                        <input type="text" name="student_name" class="form-control" 
                               value="{{ old('student_name', $user->name) }}" readonly required>
                    </div>
                    
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; color: #5f6368;">Student Number</label>
                        <input type="text" name="student_number" class="form-control" 
                               value="{{ old('student_number', $user->student_id) }}" readonly required>
                    </div>
                    
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; color: #5f6368;">Level</label>
                        @if(isset($plan) && $plan && $plan->plan_reference)
                            <input type="text" class="form-control" value="{{ $user->current_level ?? 'N/A' }}" readonly>
                        @else
                            <select name="student_level" class="form-control" required>
                                <option value="">Select Level</option>
                                <option value="100" {{ old('student_level', $user->current_level ?? '') == '100' ? 'selected' : '' }}>100 (First Year)</option>
                                <option value="200" {{ ($user->current_level ?? '') == '200' ? 'selected' : '' }}>200 (Second Year)</option>
                                <option value="300" {{ ($user->current_level ?? '') == '300' ? 'selected' : '' }}>300 (Third Year)</option>
                                <option value="400" {{ ($user->current_level ?? '') == '400' ? 'selected' : '' }}>400 (Fourth Year)</option>
                                <option value="500" {{ ($user->current_level ?? '') == '500' ? 'selected' : '' }}>500 (Fifth Year)</option>
                            </select>
                        @endif
                    </div>
                    
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; color: #5f6368;">Program of Study</label>
                        @if(!isset($plan) || !$plan || !$plan->plan_reference)
                            <input type="hidden" name="program_code" value="{{ $selectedProgramCode ?? $user->program_code ?? old('program_code') }}">
                        @endif
                        <input type="text" class="form-control" 
                               value="{{ $selectedProgramName ?? $user->program?->name ?? old('program_of_study', '') }}" readonly required>
                    </div>
                    
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; color: #5f6368;">Email Address</label>
                        <input type="text" class="form-control" value="{{ $user->email }}" readonly>
                    </div>
                    
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; color: #5f6368;">Phone Number</label>
                        <input type="text" class="form-control" value="{{ $user->phone ?? 'N/A' }}" readonly>
                    </div>
                </div>
            </div>

            <!-- Section 2: Course Selection Summary -->
            <div class="section" style="padding: 20px; background: #f9f9f9; border-radius: 8px; margin-bottom: 20px;">
                <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--primary);">2. ENROLLED COURSES - {{ $semester->name ?? 'Current Semester' }}</h3>
                
                <div class="table-responsive" style="overflow-x: auto;">
                    <table class="table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th style="padding: 12px; text-align: left; background: #f0f4ff; border: 1px solid #ddd;">Course Code</th>
                                <th style="padding: 12px; text-align: left; background: #f0f4ff; border: 1px solid #ddd;">Course Name</th>
                                <th style="padding: 12px; text-align: center; background: #f0f4ff; border: 1px solid #ddd;">Credits</th>
                                <th style="padding: 12px; text-align: right; background: #f0f4ff; border: 1px solid #ddd;">Fee (BWP)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($enrollments as $enrollment)
                            <tr>
                                <td style="padding: 10px; border: 1px solid #ddd;">{{ $enrollment->course->course_code }}</td>
                                <td style="padding: 10px; border: 1px solid #ddd;">{{ $enrollment->course->course_name }}</td>
                                <td style="padding: 10px; text-align: center; border: 1px solid #ddd;">{{ $enrollment->course->credits }}</td>
                                <td style="padding: 10px; text-align: right; border: 1px solid #ddd;">P {{ number_format($enrollment->course->fee, 2) }}</td>
                            </tr>
                            @endforeach
                            <tr style="background: #f8f9fa;">
                                <td colspan="3" style="padding: 12px; text-align: right; font-weight: 700;">TOTAL TUITION FEE:</td>
                                <td style="padding: 12px; text-align: right; font-weight: 700; color: var(--primary);">P {{ number_format($totalFees, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section 3: Payment Information -->
            <div class="section" style="padding: 20px; background: #f9f9f9; border-radius: 8px; margin-bottom: 20px;">
                <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--primary);">3. PAYMENT INFORMATION</h3>
                
                <div style="background-color: #e8f0fe; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                    <p style="margin-bottom: 10px;">
                        <strong>Total Amount Due:</strong> P {{ number_format($totalFees, 2) }}
                    </p>
                    <p style="margin-bottom: 0;">
                        <strong>Payment Terms:</strong> Full payment can be made at any time during the semester. No strict installment schedule applies.
                    </p>
                </div>

                @if(isset($plan) && $plan && $plan->plan_reference)
                    @php
                        $totalPaidAmount = $plan->payments()->where('status', 'confirmed')->sum('amount');
                        $remainingBalanceAmount = $plan->total_fees - $totalPaidAmount;
                    @endphp
                    <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px;">
                        <p style="margin-bottom: 10px;">
                            <strong>Payments Made:</strong> P {{ number_format($totalPaidAmount, 2) }}
                        </p>
                        <p style="margin-bottom: 0;">
                            <strong>Remaining Balance:</strong> 
                            <span style="color: {{ $remainingBalanceAmount > 0 ? 'var(--danger)' : 'var(--secondary)' }}; font-weight: bold;">
                                P {{ number_format($remainingBalanceAmount, 2) }}
                            </span>
                        </p>
                        @if($remainingBalanceAmount <= 0)
                            <div class="alert alert-success mt-3 mb-0" style="margin-top: 15px; padding: 10px; background: #e6f4ea; border-radius: 8px;">
                                <i class="fas fa-check-circle"></i>
                                Congratulations! Your tuition fees are fully paid.
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Section 4: Terms and Conditions -->
            <div class="section" style="padding: 20px; background: #f9f9f9; border-radius: 8px; margin-bottom: 20px;">
                <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--primary);">4. TERMS AND CONDITIONS</h3>
                
                <div class="terms-box" style="padding: 20px; background-color: #f8f9fa; border-radius: 8px; margin-bottom: 20px; max-height: 300px; overflow-y: auto; border: 1px solid var(--border);">
                    <p style="margin-bottom: 15px;"><strong>1.</strong> I the undersigned, confirm that I have read, understood the University of Botswana Tuition Fee Payment Plan for self-sponsored students and undertake to unconditionally abide by the terms and conditions of the plan.</p>
                    
                    <p style="margin-bottom: 15px;"><strong>2.</strong> I undertake to carry full responsibility for the fulfilment of my contractual obligations in terms of the payment plan agreement and shall not hold the University responsible for defaulting in any of the terms of the payment plan.</p>
                    
                    <p style="margin-bottom: 15px;"><strong>3.</strong> By appending my signature to this agreement, I solemnly confirm that I personally have full legal capacity and authority to enter into this agreement.</p>
                    
                    <p style="margin-bottom: 15px;"><strong>4.</strong> I further confirm that I have the financial ability to timeously fulfil my contractual obligations under this agreement and that the University has no contractual obligation to source funding or sponsorship for me in the event I fail to fulfil my obligations under this agreement.</p>
                    
                    <p style="margin-bottom: 15px;"><strong>5.</strong> I understand that I may make payments at my own pace throughout the semester without being bound to specific installment dates.</p>
                    
                    <p style="margin-bottom: 15px;"><strong>6.</strong> I further voluntarily accept and agree to the following conditions, that the University shall:</p>
                    <ul style="margin-left: 30px; margin-bottom: 15px;">
                        <li>Immediately cancel and terminate my registration for breach of the payment plan agreement.</li>
                        <li>Reserve the right not to offer the payment plan to me if I am found to have defaulted under the plan before.</li>
                    </ul>
                    
                    <p style="margin-bottom: 15px;"><strong>7.</strong> I accept and agree that if I fail for whatever reason to pay any amount due and owing by me:</p>
                    <ul style="margin-left: 30px; margin-bottom: 15px;">
                        <li>All outstanding fees owing to the University shall become due and payable with immediate effect;</li>
                        <li>All applicable debt collection costs, tracing fees as well as legal costs on an attorney and client scale incurred by the University in the recovery of amount owing be borne by me.</li>
                    </ul>
                    
                    <p style="margin-bottom: 15px;"><strong>8.</strong> I unconditionally authorize the University to block and deny me access to the university facilities and resources for the period that the whole or any portion of my tuition fee remains due, owing and unpaid.</p>
                    
                    <p style="margin-bottom: 0;"><strong>9.</strong> I further agree and authorize the University to deny me access to my academic results for the period owing and registering as a student of the University of Botswana for the following semester.</p>
                </div>
                
                <div style="display: flex; align-items: center; gap: 10px; margin-top: 15px;">
                    <input type="checkbox" name="terms_agreed" id="terms_agreed" value="1" required style="width: 18px; height: 18px; cursor: pointer;">
                    <label for="terms_agreed" style="cursor: pointer; margin: 0;">
                        I have read, understood and agree to the Terms and Conditions of the Tuition Fee Payment Plan
                    </label>
                </div>
            </div>

            <!-- Section 5: Signatures -->
            <div class="section" style="padding: 20px; background: #f9f9f9; border-radius: 8px; margin-bottom: 20px;">
                <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: var(--primary);">5. SIGNATURES</h3>
                
                <div class="signature-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                    <div class="signature-box" style="padding: 20px; border: 1px solid var(--border); border-radius: 8px; background: white;">
                        <div style="font-weight: 600; margin-bottom: 10px;">Student Name</div>
                        <input type="text" name="student_signature_name" class="form-control mb-2" 
                               value="{{ $user->name }}" readonly>
                        <div style="font-weight: 600; margin-bottom: 10px; margin-top: 15px;">Student Signature</div>
                        @if(isset($plan) && $plan && $plan->plan_reference)
                            <input type="text" class="form-control" value="{{ $plan->student_signature }}" readonly>
                        @else
                            <input type="text" name="student_signature" class="form-control" 
                                   placeholder="Type your full name as signature" required>
                            <div style="font-size: 0.75rem; color: #6c757d; margin-top: 5px;">Typing your name constitutes an electronic signature</div>
                        @endif
                    </div>
                    
                    <div class="signature-box" style="padding: 20px; border: 1px solid var(--border); border-radius: 8px; background: white;">
                        <div style="font-weight: 600; margin-bottom: 10px;">Date</div>
                        <input type="text" class="form-control" value="{{ now()->format('d F Y') }}" readonly>
                    </div>
                    
                    <div class="signature-box" style="padding: 20px; border: 1px solid var(--border); border-radius: 8px; background: white;">
                        <div style="font-weight: 600; margin-bottom: 10px;">For University Use</div>
                        <div style="margin-top: 15px;">University of Botswana</div>
                        <div style="font-weight: 600; margin-bottom: 10px; margin-top: 15px;">Finance Office</div>
                    </div>
                </div>
            </div>

            <!-- Section 6: Submit or Action Buttons -->
            @if(!isset($plan) || !$plan || !$plan->plan_reference)
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--border);">
                <a href="{{ route('student.courses.select') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Course Selection
                </a>
                
                <button type="submit" class="btn btn-success btn-lg" id="submitBtn" disabled>
                    <i class="fas fa-check-circle"></i> Accept and Create Payment Plan
                </button>
            </div>
            @else
            <!-- Success Message and Download Buttons for Existing Plan -->
            <div class="alert alert-success mb-4" style="background: #e6f4ea; padding: 20px; border-radius: 8px; margin: 20px 0;">
                <i class="fas fa-check-circle" style="font-size: 24px; margin-right: 10px;"></i>
                <strong style="font-size: 16px;">Payment Plan Created Successfully!</strong>
                <br>Your payment plan reference: <strong>{{ $plan->plan_reference }}</strong>
                <br>You can download a copy of this agreement for your records.
            </div>
            
            <!-- Download and Print Buttons -->
            <div style="display: flex; justify-content: center; gap: 15px; margin: 20px 0; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                <a href="{{ route('student.payment-plan.download', $plan) }}" class="btn btn-success btn-lg" style="display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-download"></i> Download PDF Agreement
                </a>
                <a href="{{ route('student.payment-plan.print', $plan) }}" class="btn btn-primary btn-lg" target="_blank" style="display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-print"></i> Print Agreement
                </a>
            </div>
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border);">
                <a href="{{ route('student.dashboard') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="{{ route('student.payment-plan.index') }}" class="btn btn-outline-primary">
                    <i class="fas fa-list"></i> View All Payment Plans
                </a>
            </div>
            @endif
        </form>
    </div>
</div>

@if(!isset($plan) || !$plan || !$plan->plan_reference)
<script>
document.addEventListener('DOMContentLoaded', function() {
    const termsCheckbox = document.getElementById('terms_agreed');
    const submitBtn = document.getElementById('submitBtn');
    const studentSignature = document.querySelector('input[name="student_signature"]');
    
    function validateForm() {
        const termsChecked = termsCheckbox ? termsCheckbox.checked : false;
        const signatureFilled = studentSignature && studentSignature.value.trim().length > 0;
        
        if (submitBtn) {
            submitBtn.disabled = !(termsChecked && signatureFilled);
        }
    }
    
    if (termsCheckbox) {
        termsCheckbox.addEventListener('change', validateForm);
    }
    if (studentSignature) {
        studentSignature.addEventListener('input', validateForm);
    }
    
    // Prevent form submission if not validated
    document.getElementById('paymentPlanForm').addEventListener('submit', function(e) {
        if (submitBtn && submitBtn.disabled) {
            e.preventDefault();
            alert('Please accept the terms and conditions and provide your signature.');
        }
    });
});
</script>
@else
<script>
// Auto-trigger download notification or offer download
document.addEventListener('DOMContentLoaded', function() {
    // Show a friendly notification that PDF is ready
    console.log('Payment plan created successfully. Use the download button to save your agreement.');
});
</script>
@endif

<style>
.contract {
    background: white;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.section {
    padding: 20px;
    background: #f9f9f9;
    border-radius: 8px;
    margin-bottom: 20px;
}

.terms-box {
    border: 1px solid #e0e0e0;
    background: #fafafa;
}

.form-check {
    display: flex;
    align-items: center;
    gap: 10px;
}

.form-check-input {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.form-check-label {
    cursor: pointer;
    margin: 0;
}

.grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.btn-group {
    display: flex;
    gap: 10px;
}

.alert-success {
    background: #e6f4ea;
    border-left: 4px solid #34a853;
    color: #137333;
}

@media (max-width: 768px) {
    .signature-grid {
        grid-template-columns: 1fr;
    }
    .grid {
        grid-template-columns: 1fr;
    }
    .contract {
        padding: 15px;
    }
    .section {
        padding: 15px;
    }
}

@media print {
    .sidebar, .topbar, .btn, .no-print, form .btn, .mobile-menu-btn {
        display: none !important;
    }
    .main-wrapper {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .contract {
        box-shadow: none;
        padding: 0;
    }
    .section {
        break-inside: avoid;
        page-break-inside: avoid;
    }
}
</style>
@endsection