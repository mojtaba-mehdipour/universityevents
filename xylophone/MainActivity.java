package com.mehrsamweb.xylophone;

import android.media.AudioAttributes;
import android.media.SoundPool;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.view.MotionEvent;
import android.view.View;
import android.widget.Button;
import androidx.appcompat.app.AppCompatActivity;

public class MainActivity extends AppCompatActivity {

    private SoundPool soundPool;
    private int sDo, sRe, sMi, sFa, sSol, sLa, sSi;
    private int welcomeSound;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);

        // ۱. ساخت SoundPool
        AudioAttributes attrs = new AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_GAME)
                .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                .build();

        soundPool = new SoundPool.Builder()
                .setMaxStreams(7)
                .setAudioAttributes(attrs)
                .build();

        // ۲. بارگذاری همه صداها
        sDo       = soundPool.load(this, R.raw.do_, 1);
        sRe       = soundPool.load(this, R.raw.re, 1);
        sMi       = soundPool.load(this, R.raw.mi, 1);
        sFa       = soundPool.load(this, R.raw.fa, 1);
        sSol      = soundPool.load(this, R.raw.sol, 1);
        sLa       = soundPool.load(this, R.raw.la, 1);
        sSi       = soundPool.load(this, R.raw.si, 1);
        welcomeSound = soundPool.load(this, R.raw.welcome, 1);

        // ۳. اتصال دکمه‌ها
        setupKey(R.id.btnDo,  sDo,  R.color.key_do,  R.color.key_do_light);
        setupKey(R.id.btnRe,  sRe,  R.color.key_re,  R.color.key_re_light);
        setupKey(R.id.btnMi,  sMi,  R.color.key_mi,  R.color.key_mi_light);
        setupKey(R.id.btnFa,  sFa,  R.color.key_fa,  R.color.key_fa_light);
        setupKey(R.id.btnSol, sSol, R.color.key_sol, R.color.key_sol_light);
        setupKey(R.id.btnLa,  sLa,  R.color.key_la,  R.color.key_la_light);
        setupKey(R.id.btnSi,  sSi,  R.color.key_si,  R.color.key_si_light);

        // ۴. ابتدا دکمه‌ها غیرفعالند
        setKeysEnabled(false);

        // ۵. وقتی صداها کامل لود شدن، موزیک خوش‌آمد پخش شه
        soundPool.setOnLoadCompleteListener(new SoundPool.OnLoadCompleteListener() {
            @Override
            public void onLoadComplete(SoundPool sp, int sampleId, int status) {
                if (sampleId == welcomeSound && status == 0) {
                    soundPool.play(welcomeSound, 1f, 1f, 0, 0, 1f);
                }
            }
        });

        // ۶. بعد از ۳ ثانیه (مدت موزیک خوش‌آمد) دکمه‌ها فعال بشن
        new Handler(Looper.getMainLooper()).postDelayed(new Runnable() {
            @Override
            public void run() {
                setKeysEnabled(true);
            }
        }, 16000);
    }

    // متد کمکی: کلید رو با صدا، رنگ عادی و رنگ روشن وصل می‌کنه
    private void setupKey(int buttonId, final int soundId,
                          final int normalColor, final int lightColor) {
        final Button button = findViewById(buttonId);

        button.setOnTouchListener(new View.OnTouchListener() {
            @Override
            public boolean onTouch(View v, MotionEvent event) {
                if (!v.isEnabled()) return false;

                switch (event.getAction()) {
                    case MotionEvent.ACTION_DOWN:
                        // انگشت گذاشته شد → رنگ روشن‌تر + کوچیک‌تر + پخش صدا
                        button.setBackgroundTintList(
                                getResources().getColorStateList(lightColor, null));
                        button.setScaleX(0.92f);
                        button.setScaleY(0.92f);
                        soundPool.play(soundId, 1f, 1f, 0, 0, 1f);
                        break;

                    case MotionEvent.ACTION_UP:
                    case MotionEvent.ACTION_CANCEL:
                        // انگشت برداشته شد → برگشت به حالت عادی
                        button.setBackgroundTintList(
                                getResources().getColorStateList(normalColor, null));
                        button.setScaleX(1f);
                        button.setScaleY(1f);
                        break;
                }
                return true;
            }
        });
    }

    // فعال/غیرفعال کردن همه کلیدها
    private void setKeysEnabled(boolean enabled) {
        int[] ids = {R.id.btnDo, R.id.btnRe, R.id.btnMi, R.id.btnFa,
                R.id.btnSol, R.id.btnLa, R.id.btnSi};
        for (int id : ids) {
            findViewById(id).setEnabled(enabled);
        }
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        if (soundPool != null) {
            soundPool.release();
            soundPool = null;
        }
    }
}