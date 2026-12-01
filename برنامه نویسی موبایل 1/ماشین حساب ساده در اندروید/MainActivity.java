package com.example.calculator;

import android.os.Bundle;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.TextView;
import android.widget.Toast;
import androidx.appcompat.app.AppCompatActivity;

public class MainActivity extends AppCompatActivity {

    EditText editText1, editText2;
    TextView textResult;
    Button btnAdd, btnSub, btnMul, btnDiv;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);

        // اتصال ویوها
        editText1 = findViewById(R.id.editText1);
        editText2 = findViewById(R.id.editText2);
        textResult = findViewById(R.id.textResult);
        btnAdd = findViewById(R.id.btnAdd);
        btnSub = findViewById(R.id.btnSub);
        btnMul = findViewById(R.id.btnMul);
        btnDiv = findViewById(R.id.btnDiv);

        // دکمه جمع
        btnAdd.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                calculate('+');
            }
        });

        // دکمه تفریق
        btnSub.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                calculate('-');
            }
        });

        // دکمه ضرب
        btnMul.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                calculate('*');
            }
        });

        // دکمه تقسیم
        btnDiv.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                calculate('/');
            }
        });
    }

    // متد اصلی محاسبه
    private void calculate(char operator) {
        String s1 = editText1.getText().toString().trim();
        String s2 = editText2.getText().toString().trim();

        // بررسی خالی نبودن
        if (s1.isEmpty() || s2.isEmpty()) {
            Toast.makeText(this, "لطفاً هر دو عدد را وارد کنید", Toast.LENGTH_SHORT).show();
            return;
        }

        double num1, num2;
        try {
            num1 = Double.parseDouble(s1);
            num2 = Double.parseDouble(s2);
        } catch (NumberFormatException e) {
            Toast.makeText(this, "عدد وارد شده معتبر نیست", Toast.LENGTH_SHORT).show();
            return;
        }

        double result = 0;

        switch (operator) {
            case '+':
                result = num1 + num2;
                break;
            case '-':
                result = num1 - num2;
                break;
            case '*':
                result = num1 * num2;
                break;
            case '/':
                // بررسی تقسیم بر صفر
                if (num2 == 0) {
                    textResult.setText("نتیجه: خطا - تقسیم بر صفر مجاز نیست!");
                    return;
                }
                result = num1 / num2;
                break;
        }

        textResult.setText("نتیجه: " + result);
    }
}