package com.mehrsamweb.guessgamenumber;

import android.os.Bundle;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.TextView;
import androidx.appcompat.app.AppCompatActivity;
import java.util.Random;

public class MainActivity extends AppCompatActivity {

    // متغیرهای بازی
    private int secretNumber;
    private int attempts;

    // ویوها
    private EditText guessInput;
    private Button guessButton;
    private Button newGameButton;
    private TextView resultText;
    private TextView attemptsText;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);

        // اتصال ویوها به کد
        guessInput = findViewById(R.id.guessInput);
        guessButton = findViewById(R.id.guessButton);
        newGameButton = findViewById(R.id.newGameButton);
        resultText = findViewById(R.id.resultText);
        attemptsText = findViewById(R.id.attemptsText);

        // شروع بازی
        startNewGame();

        // کلیک دکمه حدس
        guessButton.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                checkGuess();
            }
        });

        // کلیک دکمه بازی جدید
        newGameButton.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                startNewGame();
            }
        });
    }

    // شروع یا ریست بازی
    private void startNewGame() {
        secretNumber = new Random().nextInt(100) + 1; // عدد بین ۱ تا ۱۰۰
        attempts = 0;

        guessInput.setText("");
        resultText.setText(R.string.welcome_message);
        resultText.setTextColor(getColor(R.color.purple_dark));
        resultText.setBackgroundColor(getColor(R.color.yellow_accent));

        attemptsText.setText(getString(R.string.label_attempts, attempts));

        guessButton.setEnabled(true);
        guessInput.setEnabled(true);
    }

    // بررسی حدس کاربر
    private void checkGuess() {
        String input = guessInput.getText().toString().trim();

        // بررسی خالی نبودن
        if (input.isEmpty()) {
            resultText.setText(R.string.msg_empty);
            resultText.setTextColor(getColor(R.color.white));
            resultText.setBackgroundColor(getColor(R.color.red_error));
            return;
        }

        int guess;
        try {
            guess = Integer.parseInt(input);
        } catch (NumberFormatException e) {
            resultText.setText(R.string.msg_invalid);
            resultText.setTextColor(getColor(R.color.white));
            resultText.setBackgroundColor(getColor(R.color.red_error));
            return;
        }

        // بررسی بازه ۱ تا ۱۰۰
        if (guess < 1 || guess > 100) {
            resultText.setText(R.string.msg_invalid);
            resultText.setTextColor(getColor(R.color.white));
            resultText.setBackgroundColor(getColor(R.color.red_error));
            return;
        }

        attempts++;
        attemptsText.setText(getString(R.string.label_attempts, attempts));

        // مقایسه حدس با عدد مخفی
        if (guess < secretNumber) {
            resultText.setText(R.string.msg_too_small);
            resultText.setTextColor(getColor(R.color.white));
            resultText.setBackgroundColor(getColor(R.color.orange_accent));
        } else if (guess > secretNumber) {
            resultText.setText(R.string.msg_too_big);
            resultText.setTextColor(getColor(R.color.white));
            resultText.setBackgroundColor(getColor(R.color.orange_accent));
        } else {
            // برنده شد!
            resultText.setText(getString(R.string.msg_win, attempts));
            resultText.setTextColor(getColor(R.color.white));
            resultText.setBackgroundColor(getColor(R.color.green_success));

            // غیرفعال کردن ورودی بعد از برد
            guessButton.setEnabled(false);
            guessInput.setEnabled(false);
        }

        guessInput.setText("");
    }
}