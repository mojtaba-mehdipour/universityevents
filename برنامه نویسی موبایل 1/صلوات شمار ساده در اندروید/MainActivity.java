package com.mehrsamweb.myapplication;

import android.os.Bundle;
import android.view.View;
import android.widget.Button;
import android.widget.TextView;

import androidx.activity.EdgeToEdge;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.graphics.Insets;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowInsetsCompat;

public class MainActivity extends AppCompatActivity {

    // === تعریف متغیرهای سراسری (فیلدهای کلاس) ===

    // TextView برای نمایش عدد شمارنده
    private TextView tvCounter;

    // دکمه افزایش شمارنده
    private Button btnCount;

    // دکمه ریست شمارنده
    private Button btnReset;

    // متغیر شمارنده که مقدار عددی صلوات رو نگه می‌داره (از صفر شروع می‌شه)
    private int counter = 0;

    // کلید برای ذخیره و بازیابی مقدار شمارنده هنگام چرخش صفحه
    private static final String KEY_COUNTER = "counter_key";

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        // فعال‌سازی حالت Edge-to-Edge (کشیدن محتوا تا لبه‌های صفحه)
        EdgeToEdge.enable(this);

        // اتصال فایل XML (لایه) به این اکتیویتی
        setContentView(R.layout.activity_main);

        // تنظیم فاصله (padding) برای لایه اصلی تا محتوا زیر نوار وضعیت (status bar) نره
        // این بخش مربوط به Edge-to-Edge است و هیچ کد منطقی نباید داخلش نوشته بشه
        ViewCompat.setOnApplyWindowInsetsListener(findViewById(R.id.main), (v, insets) -> {
            // گرفتن اندازه نوارهای سیستم (وضعیت و ناوبری)
            Insets systemBars = insets.getInsets(WindowInsetsCompat.Type.systemBars());
            // اعمال فاصله به لایه اصلی
            v.setPadding(systemBars.left, systemBars.top, systemBars.right, systemBars.bottom);
            return insets;
        });

        // === پیدا کردن ویوها از روی id در XML ===

        // پیدا کردن TextView با شناسه tvCounter
        tvCounter = findViewById(R.id.tvCounter);

        // پیدا کردن دکمه افزایش با شناسه btnCount
        btnCount = findViewById(R.id.btnCount);

        // پیدا کردن دکمه ریست با شناسه btnReset
        btnReset = findViewById(R.id.btnReset);

        // === بازیابی مقدار شمارنده بعد از چرخش صفحه یا بازسازی اکتیویتی ===
        if (savedInstanceState != null) {
            // اگر مقدار قبلی ذخیره شده بود، اون رو برمی‌گردونیم
            counter = savedInstanceState.getInt(KEY_COUNTER, 0);
            // و بلافاصله در TextView نمایش می‌دیم
            tvCounter.setText(String.valueOf(counter));
        }

        // === رویداد کلیک دکمه افزایش (صلوات بفرست) ===
        btnCount.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                // یک واحد به شمارنده اضافه می‌کنیم
                counter++;
                // عدد جدید رو به متن تبدیل کرده و در TextView نمایش می‌دیم
                // String.valueOf(counter) عدد int رو به String تبدیل می‌کنه
                tvCounter.setText(String.valueOf(counter));
            }
        });

        // === رویداد کلیک دکمه ریست ===
        btnReset.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                // شمارنده رو صفر می‌کنیم
                counter = 0;
                // صفر رو در TextView نمایش می‌دیم
                tvCounter.setText("0");
            }
        });
    }

    // === ذخیره مقدار شمارنده قبل از نابودی اکتیویتی (مثلاً چرخش صفحه) ===
    @Override
    protected void onSaveInstanceState(Bundle outState) {
        super.onSaveInstanceState(outState);
        // ذخیره مقدار counter با کلید مشخص
        outState.putInt(KEY_COUNTER, counter);
    }
}