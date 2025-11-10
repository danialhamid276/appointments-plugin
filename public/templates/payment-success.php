<?php
$booking = $data['booking'];
$payment_status = $data['payment_status'];
?>
<!DOCTYPE html>
<html dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>پرداخت موفق - <?php bloginfo('name'); ?></title>
    <style>
        body { 
            font-family: Tahoma, Arial, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0; 
            padding: 0; 
            direction: rtl;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container { 
            max-width: 600px; 
            background: white; 
            padding: 40px; 
            border-radius: 15px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
        }
        .success-icon {
            font-size: 80px;
            color: #28a745;
            margin-bottom: 20px;
        }
        h1 { 
            color: #28a745; 
            margin-bottom: 20px;
            font-size: 28px;
        }
        .booking-info { 
            background: #f8f9fa; 
            padding: 20px; 
            border-radius: 8px; 
            margin: 25px 0; 
            text-align: right;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e9ecef;
        }
        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        .info-label {
            font-weight: bold;
            color: #495057;
        }
        .info-value {
            color: #212529;
        }
        .payment-status {
            background: #d4edda;
            color: #155724;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 15px 0;
            display: inline-block;
        }
        .actions { 
            margin-top: 30px; 
        }
        .button { 
            display: inline-block; 
            padding: 12px 25px; 
            background: #0073aa; 
            color: white; 
            text-decoration: none; 
            border-radius: 5px; 
            margin: 0 10px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        .button:hover {
            background: #005a87;
            transform: translateY(-2px);
        }
        .button-secondary {
            background: #6c757d;
        }
        .button-secondary:hover {
            background: #545b62;
        }
        .confirmation-message {
            color: #28a745;
            font-size: 18px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-icon">✅</div>
        <h1>پرداخت شما با موفقیت انجام شد</h1>
        
        <div class="confirmation-message">
            رزرو شما تأیید شد و اطلاعات آن برای شما ارسال گردید.
        </div>
        
        <?php if ($booking): ?>
            <div class="booking-info">
                <div class="info-row">
                    <span class="info-label">شماره رزرو:</span>
                    <span class="info-value">#<?php echo $booking->id; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">خدمت:</span>
                    <span class="info-value"><?php echo $booking->service_name; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">ارائه دهنده:</span>
                    <span class="info-value"><?php echo $booking->provider_name; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">تاریخ و زمان:</span>
                    <span class="info-value">
                        <?php 
                        $date_format = get_option('appointments_date_format', 'jalali');
                        if ($date_format === 'jalali') {
                            echo Jalali_Date::convert_date($booking->appointment_date, 'Y/m/d');
                        } else {
                            echo $booking->appointment_date;
                        }
                        ?> 
                        ساعت <?php echo $booking->appointment_time; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">مبلغ پرداختی:</span>
                    <span class="info-value"><?php echo Appointments_Utilities::format_price($booking->price, $booking->currency); ?></span>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="payment-status">
            ✅ وضعیت پرداخت: <?php echo $payment_status['payment_status'] === 'paid' ? 'تأیید شده' : 'در حال بررسی'; ?>
        </div>
        
        <div class="actions">
            <a href="<?php echo home_url(); ?>" class="button">بازگشت به صفحه اصلی</a>
            <a href="<?php echo home_url('/my-bookings'); ?>" class="button button-secondary">مشاهده رزروهای من</a>
        </div>
        
        <p style="margin-top: 20px; color: #666; font-size: 14px;">
            یک ایمیل تأیید به آدرس <?php echo $booking->customer_email ?: $booking->customer_phone; ?> ارسال شد.
        </p>
    </div>
</body>
</html>