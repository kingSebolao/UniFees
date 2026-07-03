<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Plan Agreement - {{ $plan->plan_reference }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: white;
            padding: 40px;
            color: #333;
            line-height: 1.6;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #1a73e8;
            padding-bottom: 20px;
        }
        
        .header h1 {
            color: #1a73e8;
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .header h2 {
            font-size: 18px;
            font-weight: 500;
            color: #666;
        }
        
        .header h3 {
            font-size: 16px;
            color: #34a853;
            margin-top: 10px;
        }
        
        .section {
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #1a73e8;
            border-bottom: 1px solid #ddd;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            margin-bottom: 10px;
        }
        
        .detail-label {
            font-weight: 600;
            color: #666;
            font-size: 14px;
        }
        
        .detail-value {
            font-size: 16px;
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        th {
            background: #f0f4ff;
            color: #1a73e8;
            font-weight: 600;
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        
        td {
            padding: 10px 12px;
            border: 1px solid #ddd;
        }
        
        .text-right {
            text-align: right;
        }
        
        .font-bold {
            font-weight: 700;
        }
        
        .text-primary {
            color: #1a73e8;
        }
        
        .text-success {
            color: #34a853;
        }
        
        .signature-section {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px dashed #ddd;
        }
        
        .signature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 20px;
        }
        
        .signature-box {
            border-top: 1px solid #333;
            padding-top: 10px;
            margin-top: 20px;
        }
        
        .signature-label {
            font-weight: 600;
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .signature-value {
            font-size: 16px;
            font-family: 'Courier New', monospace;
        }
        
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 12px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-success {
            background: #e6f4ea;
            color: #137333;
        }
        
        .badge-warning {
            background: #fef7e0;
            color: #b45f06;
        }
        
        @media print {
            body {
                padding: 20px;
            }
            
            .no-print {
                display: none;
            }
            
            .signature-section {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>UNIVERSITY OF BOTSWANA</h1>
        <h2>TUITION FEE PAYMENT PLAN AGREEMENT</h2>
        <h3>Reference: {{ $plan->plan_reference }}</h3>
    </div>

    <div class="section">
        <div class="section-title">1. STUDENT DETAILS</div>
        <div class="details-grid">
            <div class="detail-item">
                <div class="detail-label">Full Name</div>
                <div class="detail-value">{{ $plan->user->name }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Student Number</div>
                <div class="detail-value">{{ $plan->user->student_id }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Programme of Study</div>
                <div class="detail-value">{{ $plan->user->program->name ?? 'N/A' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Level</div>
                <div class="detail-value">Level {{ $plan->user->current_level ?? 'N/A' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Faculty</div>
                <div class="detail-value">{{ $plan->user->program->faculty->name ?? 'N/A' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Semester</div>
                <div class="detail-value">{{ $plan->semester->name }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">2. PAYMENT DETAILS</div>
        <table>
            <thead>
                <tr>
                    <th>Instalment</th>
                    <th>Due Date</th>
                    <th class="text-right">Amount (BWP)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($plan->installments as $installment)
                <tr>
                    <td>{{ $installment->installment_number == 1 ? 'Deposit' : 'Instalment ' . ($installment->installment_number - 1) }}</td>
                    <td>{{ $installment->due_date->format('d F Y') }}</td>
                    <td class="text-right font-bold">P {{ number_format($installment->amount, 2) }}</td>
                    <td>
                        <span class="badge badge-{{ $installment->status === 'paid' ? 'success' : 'warning' }}">
                            {{ ucfirst($installment->status) }}
                        </span>
                    </td>
                </tr>
                @endforeach
                <tr style="background: #f8f9fa;">
                    <td colspan="2" class="text-right font-bold">TOTAL TUITION FEE:</td>
                    <td class="text-right font-bold text-primary">P {{ number_format($plan->total_fees, 2) }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="2" class="text-right font-bold">TOTAL PAID:</td>
                    <td class="text-right font-bold text-success">P {{ number_format($totalPaid, 2) }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="2" class="text-right font-bold">REMAINING BALANCE:</td>
                    <td class="text-right font-bold {{ $remainingBalance > 0 ? 'text-danger' : 'text-success' }}">
                        P {{ number_format($remainingBalance, 2) }}
                    </td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">3. TERMS AND CONDITIONS</div>
        <p>1. I the undersigned, confirm that I have read, understood the University of Botswana Tuition Fee Payment Plan for self-sponsored students and undertake to unconditionally abide by the terms and conditions of the plan.</p>
        
        <p>2. I undertake to carry full responsibility for the fulfilment of my contractual obligations in terms of the payment plan agreement and shall not hold the University responsible for defaulting in any of the terms of the payment plan.</p>
        
        <p>3. By appending my signature to this agreement, I solemnly confirm that I personally have full legal capacity and authority to enter into this agreement.</p>
        
        <p>4. I further confirm that I have the financial ability to timeously fulfil my contractual obligations under this agreement and that the University has no contractual obligation to source funding or sponsorship for me in the event I fail to fulfil my obligations under this agreement.</p>
        
        <p>5. I further voluntarily accept and agree to the following conditions, that the University shall:</p>
        <ul style="margin-left: 30px;">
            <li>Immediately cancel and terminate my registration for breach of the payment plan agreement.</li>
            <li>Reserve the right not to offer the payment plan to me if I am found to have defaulted under the plan before.</li>
            <li>Reserve the right to claim interest on all payments in unpaid tuition fee arrears.</li>
        </ul>
        
        <p>6. I accept and agree that if I fail for whatever reason to pay any amount due and owing by me on time or as and when it becomes due and payable:</p>
        <ul style="margin-left: 30px;">
            <li>All outstanding fees owing to the University shall become due and payable with immediate effect;</li>
            <li>All applicable debt collection costs, tracing fees as well as legal costs on an attorney and client scale incurred by the University in the recovery of amount owing be borne by me.</li>
        </ul>
        
        <p>7. I unconditionally authorize the University to block and deny me access to the university facilities and resources for the period that the whole or any portion of my tuition fee remains due, owing and unpaid at the end of each semester.</p>
        
        <p>8. I further agree and authorize the University to deny me access to my academic results for the period owing and registering as a student of the University of Botswana for the following semester.</p>
    </div>

    <div class="signature-section">
        <div class="section-title">4. SIGNATURES</div>
        
        <div class="signature-grid">
            <div>
                <div class="signature-label">Student Name</div>
                <div class="signature-value">{{ $plan->student_signature_name ?? $plan->user->name }}</div>
                <div class="signature-box">
                    <div class="signature-label">Student Signature</div>
                    <div class="signature-value">{{ $plan->student_signature }}</div>
                </div>
            </div>
            
            @if($plan->parent_signature_name)
            <div>
                <div class="signature-label">Parent/Guardian Name</div>
                <div class="signature-value">{{ $plan->parent_signature_name }}</div>
                <div class="signature-box">
                    <div class="signature-label">Parent/Guardian Signature</div>
                    <div class="signature-value">{{ $plan->parent_signature }}</div>
                </div>
            </div>
            @endif
            
            <div>
                <div class="signature-label">For University Use</div>
                <div class="signature-value">Director, Financial Services</div>
                <div class="signature-box">
                    <div class="signature-label">Date Approved</div>
                    <div class="signature-value">{{ $plan->signed_at ? $plan->signed_at->format('d F Y') : now()->format('d F Y') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer">
        <p>This document is a legally binding agreement between the University of Botswana and the student.</p>
        <p>Generated on: {{ now()->format('d F Y H:i:s') }}</p>
    </div>

    <div class="no-print text-center mt-4">
    <a href="{{ route('student.payment-plan.download', $plan) }}" class="btn btn-success">
        <i class="fas fa-download"></i> Download PDF
    </a>
    <button onclick="window.print()" class="btn btn-primary">
        <i class="fas fa-print"></i> Print Agreement
    </button>
    <button onclick="window.close()" class="btn btn-secondary">
        <i class="fas fa-times"></i> Close
    </button>
</div>

    <style>
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            margin: 0 5px;
        }
        
        .btn-primary {
            background: #1a73e8;
            color: white;
        }
        
        .btn-secondary {
            background: #f1f3f4;
            color: #333;
        }
        
        .text-danger {
            color: #ea4335;
        }
        
        .text-success {
            color: #34a853;
        }
    </style>
</body>
</html>