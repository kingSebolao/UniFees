<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Plan Agreement - {{ $plan->plan_reference }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif;
            background: white;
            padding: 20px;
            color: #333;
            line-height: 1.5;
            font-size: 11pt;
        }
        
        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #1a73e8;
            padding-bottom: 15px;
        }
        
        .header h1 {
            color: #1a73e8;
            font-size: 20pt;
            margin-bottom: 5px;
        }
        
        .header h2 {
            font-size: 14pt;
            font-weight: 500;
            color: #666;
        }
        
        .header h3 {
            font-size: 12pt;
            color: #34a853;
            margin-top: 8px;
        }
        
        .section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        
        .section-title {
            font-size: 13pt;
            font-weight: 600;
            color: #1a73e8;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
            margin-bottom: 12px;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 15px;
        }
        
        .detail-item {
            margin-bottom: 8px;
        }
        
        .detail-label {
            font-weight: 600;
            color: #666;
            font-size: 10pt;
        }
        
        .detail-value {
            font-size: 11pt;
            color: #333;
            margin-top: 3px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        
        th {
            background: #e8f0fe;
            color: #1a73e8;
            font-weight: 600;
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
            font-size: 10pt;
        }
        
        td {
            padding: 8px 10px;
            border: 1px solid #ddd;
            font-size: 10pt;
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
        
        .text-danger {
            color: #ea4335;
        }
        
        .signature-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px dashed #ddd;
            page-break-inside: avoid;
        }
        
        .signature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 15px;
        }
        
        .signature-box {
            border-top: 1px solid #333;
            padding-top: 10px;
            margin-top: 20px;
        }
        
        .signature-label {
            font-weight: 600;
            color: #666;
            font-size: 9pt;
            margin-bottom: 5px;
        }
        
        .signature-value {
            font-size: 11pt;
            font-family: 'Courier New', monospace;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 8pt;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 9pt;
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
        
        .terms-list {
            margin-left: 20px;
            margin-bottom: 10px;
        }
        
        .terms-list li {
            margin-bottom: 6px;
        }
        
        .watermark {
            position: fixed;
            bottom: 50%;
            right: 0;
            opacity: 0.05;
            font-size: 50pt;
            transform: rotate(-45deg);
            pointer-events: none;
        }
        
        @page {
            margin: 1.5cm;
        }
        
        .payment-summary {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
        }
        
        .payment-summary table {
            margin: 0;
        }
        
        .payment-summary td {
            border: none;
            padding: 5px 0;
        }
    </style>
</head>
<body>
    <div class="watermark">UNIVERSITY OF BOTSWANA</div>
    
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
                <div class="detail-value"><strong>{{ $plan->user->name }}</strong></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Student Number</div>
                <div class="detail-value">{{ $plan->user->student_id ?? 'N/A' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Programme of Study</div>
                <div class="detail-value">{{ $plan->user->program->name ?? 'N/A' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Level</div>
                <div class="detail-value">{{ $plan->user->current_level ?? 'N/A' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Faculty</div>
                <div class="detail-value">{{ $plan->user->program->faculty->name ?? 'N/A' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Email</div>
                <div class="detail-value">{{ $plan->user->email }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Phone</div>
                <div class="detail-value">{{ $plan->user->phone ?? 'N/A' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Semester</div>
                <div class="detail-value"><strong>{{ $plan->semester->name }}</strong></div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">2. ENROLLED COURSES</div>
        <table>
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Credits</th>
                    <th class="text-right">Fee (BWP)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($enrollments as $enrollment)
                <tr>
                    <td>{{ $enrollment->course->course_code }}</td>
                    <td>{{ $enrollment->course->course_name }}</td>
                    <td class="text-right">{{ $enrollment->course->credits }}</td>
                    <td class="text-right">P {{ number_format($enrollment->course->fee, 2) }}</td>
                </tr>
                @endforeach
                <tr style="background: #f8f9fa;">
                    <td colspan="3" class="text-right font-bold">TOTAL TUITION FEE:</td>
                    <td class="text-right font-bold text-primary">P {{ number_format($totalFees, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">3. PAYMENT SUMMARY</div>
        <div class="payment-summary">
            <table>
                <tr>
                    <td style="width: 50%;"><strong>Total Amount Due:</strong></td>
                    <td class="text-right"><strong>P {{ number_format($totalFees, 2) }}</strong></td>
                </tr>
                <tr>
                    <td><strong>Amount Paid:</strong></td>
                    <td class="text-right text-success"><strong>P {{ number_format($totalPaid, 2) }}</strong></td>
                </tr>
                <tr style="border-top: 2px solid #ddd;">
                    <td><strong>Remaining Balance:</strong></td>
                    <td class="text-right {{ $remainingBalance > 0 ? 'text-danger' : 'text-success' }}">
                        <strong>P {{ number_format($remainingBalance, 2) }}</strong>
                    </td>
                </tr>
            </table>
        </div>
        
        @if($remainingBalance <= 0)
        <div style="background: #e6f4ea; padding: 12px; border-radius: 8px; margin-top: 10px; text-align: center;">
            <strong style="color: #137333;">✓ FULLY PAID - Congratulations!</strong>
        </div>
        @elseif($totalPaid > 0)
        <div style="background: #fef7e0; padding: 12px; border-radius: 8px; margin-top: 10px; text-align: center;">
            <strong style="color: #b45f06;">⚠ Partial Payment - Balance remaining: P {{ number_format($remainingBalance, 2) }}</strong>
        </div>
        @endif
    </div>

    <div class="section">
        <div class="section-title">4. TERMS AND CONDITIONS</div>
        <p><strong>1.</strong> I the undersigned, confirm that I have read, understood the University of Botswana Tuition Fee Payment Plan for self-sponsored students and undertake to unconditionally abide by the terms and conditions of the plan.</p>
        
        <p><strong>2.</strong> I undertake to carry full responsibility for the fulfilment of my contractual obligations in terms of the payment plan agreement and shall not hold the University responsible for defaulting in any of the terms of the payment plan.</p>
        
        <p><strong>3.</strong> By appending my signature to this agreement, I solemnly confirm that I personally have full legal capacity and authority to enter into this agreement.</p>
        
        <p><strong>4.</strong> I further confirm that I have the financial ability to timeously fulfil my contractual obligations under this agreement and that the University has no contractual obligation to source funding or sponsorship for me in the event I fail to fulfil my obligations under this agreement.</p>
        
        <p><strong>5.</strong> I further voluntarily accept and agree to the following conditions, that the University shall:</p>
        <ul class="terms-list">
            <li>Immediately cancel and terminate my registration for breach of the payment plan agreement.</li>
            <li>Reserve the right not to offer the payment plan to me if I am found to have defaulted under the plan before.</li>
        </ul>
        
        <p><strong>6.</strong> I accept and agree that if I fail for whatever reason to pay any amount due and owing by me on time or as and when it becomes due and payable:</p>
        <ul class="terms-list">
            <li>All outstanding fees owing to the University shall become due and payable with immediate effect;</li>
            <li>All applicable debt collection costs, tracing fees as well as legal costs on an attorney and client scale incurred by the University in the recovery of amount owing be borne by me.</li>
        </ul>
        
        <p><strong>7.</strong> I unconditionally authorize the University to block and deny me access to the university facilities and resources for the period that the whole or any portion of my tuition fee remains due, owing and unpaid at the end of each semester.</p>
        
        <p><strong>8.</strong> I further agree and authorize the University to deny me access to my academic results for the period owing and registering as a student of the University of Botswana for the following semester.</p>
    </div>

    <div class="signature-section">
        <div class="section-title">5. SIGNATURES</div>
        
        <div class="signature-grid">
            <div>
                <div class="signature-label">Student Name</div>
                <div class="signature-value">{{ $plan->user->name }}</div>
                <div class="signature-box">
                    <div class="signature-label">Student Signature</div>
                    <div class="signature-value">{{ $plan->student_signature }}</div>
                </div>
            </div>
            
            <div>
                <div class="signature-label">Date</div>
                <div class="signature-value">{{ $plan->signed_at ? $plan->signed_at->format('d F Y') : now()->format('d F Y') }}</div>
                <div class="signature-box">
                    <div class="signature-label">Place</div>
                    <div class="signature-value">Gaborone, Botswana</div>
                </div>
            </div>
            
            <div>
                <div class="signature-label">For University Use</div>
                <div class="signature-value">University of Botswana</div>
                <div class="signature-box">
                    <div class="signature-label">Finance Office</div>
                    <div class="signature-value">Authorized Signatory</div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer">
        <p>This document is a legally binding agreement between the University of Botswana and the student.</p>
        <p>Generated on: {{ now()->format('d F Y H:i:s') }}</p>
        <p>Document ID: {{ $plan->plan_reference }}</p>
    </div>
</body>
</html>