package com.mehrsamweb.xylophone;

import android.content.Intent;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.widget.TextView;
import androidx.appcompat.app.AppCompatActivity;

public class SplashActivity extends AppCompatActivity {

    private static final int SPLASH_DURATION = 10000; // ۱۰ ثانیه

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_splash);

        // نمایش شماره نسخه از BuildConfig
        TextView versionText = findViewById(R.id.splashVersion);
        versionText.setText(getString(R.string.splash_version,
                BuildConfig.VERSION_NAME));

        // بعد از ۱۰ ثانیه برو به صفحه اصلی
        new Handler(Looper.getMainLooper()).postDelayed(new Runnable() {
            @Override
            public void run() {
                startActivity(new Intent(SplashActivity.this, MainActivity.class));
                finish();
            }
        }, SPLASH_DURATION);
    }
}