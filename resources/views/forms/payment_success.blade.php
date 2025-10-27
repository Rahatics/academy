@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">পেমেন্ট সফল</h4>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="avatar avatar-lg bg-success-subtle text-success rounded-circle mx-auto mb-3">
                            <i class='bx bx-check-circle bx-lg'></i>
                        </div>
                        <h5 class="mb-2">পেমেন্ট সফলভাবে সম্পন্ন হয়েছে!</h5>
                        <p class="text-muted">আপনার আবেদন ফি সফলভাবে গ্রহণ করা হয়েছে। নিচের তথ্য সংরক্ষণ করুন।</p>
                    </div>
                    
                    <!-- Applicant Information -->
                    <div class="mb-4">
                        <h6 class="border-bottom pb-2 mb-3">আবেদনকারীর তথ্য</h6>
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>আবেদনকারীর নাম</span>
                                <strong>{{ $application->name }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>আবেদন আইডি</span>
                                <strong>{{ $application->application_id }}</strong>
                            </li>
                            @if($application->data['student_name_bengali'] ?? null)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>শিক্ষার্থীর নাম (বাংলায়)</span>
                                <strong>{{ $application->data['student_name_bengali'] }}</strong>
                            </li>
                            @endif
                            @if($application->data['student_name_english'] ?? null)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>শিক্ষার্থীর নাম (ইংরেজিতে)</span>
                                <strong>{{ $application->data['student_name_english'] }}</strong>
                            </li>
                            @endif
                            @if($application->data['father_name_bengali'] ?? null)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>পিতার নাম</span>
                                <strong>{{ $application->data['father_name_bengali'] }}</strong>
                            </li>
                            @endif
                            @if($application->data['mother_name_bengali'] ?? null)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>মাতার নাম</span>
                                <strong>{{ $application->data['mother_name_bengali'] }}</strong>
                            </li>
                            @endif
                        </ul>
                    </div>
                    
                    <!-- Payment Information -->
                    <div class="mb-4">
                        <h6 class="border-bottom pb-2 mb-3">পেমেন্ট তথ্য</h6>
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>পাবলিক আবেদন কোড</span>
                                <strong>{{ $application->public_application_code }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>ইনভয়েস</span>
                                <strong>{{ $application->internal_invoice }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>মোট ফি</span>
                                <strong>{{ number_format($application->total_fee) }} ৳</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>পেমেন্ট সময়</span>
                                <strong>{{ optional($application->paid_at)->format('Y-m-d H:i') }}</strong>
                            </li>
                        </ul>
                    </div>
                    
                    <!-- Additional Information -->
                    <div class="mb-4">
                        <h6 class="border-bottom pb-2 mb-3">অতিরিক্ত তথ্য</h6>
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>আবেদনের তারিখ</span>
                                <strong>{{ $application->created_at->format('Y-m-d') }}</strong>
                            </li>
                            @if($application->subject)
                                @php
                                    $subject = $application->subjectByCode;
                                @endphp
                                @if($subject)
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>আবেদনকৃত বিষয়</span>
                                    <strong>{{ $subject->name }}</strong>
                                </li>
                                @endif
                            @endif
                            @if($application->academic_class)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>শ্রেণি</span>
                                <strong>{{ $application->academic_class }}</strong>
                            </li>
                            @endif
                        </ul>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <a href="/" class="btn btn-primary">হোমে ফিরুন</a>
                        <a href="{{ route('forms.payment.receipt-pdf', $application) }}" class="btn btn-success">
                            <i class='bx bx-download me-1'></i>পিডিএফ রশিদ ডাউনলোড করুন
                        </a>
                        <a href="javascript:window.print()" class="btn btn-outline-secondary">
                            <i class='bx bx-printer me-1'></i>প্রিন্ট করুন
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        body * {
            visibility: hidden;
        }
        .card, .card * {
            visibility: visible;
        }
        .card {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            box-shadow: none;
            border: none;
        }
        .btn {
            display: none;
        }
        .card-header {
            background-color: #28a745 !important;
            color: white !important;
        }
    }
</style>
@endsection