package io.wirechat.mobile;

import android.animation.ValueAnimator;
import android.content.Context;
import android.graphics.Canvas;
import android.graphics.LinearGradient;
import android.graphics.Matrix;
import android.graphics.Paint;
import android.graphics.Shader;
import android.util.AttributeSet;
import android.view.View;
import android.view.animation.LinearInterpolator;

/** Progress for top-level documents only. Wirechat handles in-page navigation. */
public final class LoadingStrip extends View {
    private final Paint paint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Matrix shift = new Matrix();
    private final ValueAnimator wave = ValueAnimator.ofFloat(0f, 1f);
    private final ValueAnimator fill = new ValueAnimator();
    private float position;
    private float target;
    private boolean loading;

    public LoadingStrip(Context context, AttributeSet attrs) {
        super(context, attrs);
        wave.setDuration(960);
        wave.setInterpolator(new LinearInterpolator());
        wave.setRepeatCount(ValueAnimator.INFINITE);
        wave.addUpdateListener(animation -> {
            shift.setTranslate(getWidth() * (float) animation.getAnimatedValue(), 0);
            if (paint.getShader() != null) paint.getShader().setLocalMatrix(shift);
            invalidate();
        });
        fill.addUpdateListener(animation -> {
            position = (float) animation.getAnimatedValue();
            invalidate();
        });
    }

    @Override protected void onSizeChanged(int width, int height, int oldWidth, int oldHeight) {
        if (width <= 0) return;
        int brand = getContext().getColor(R.color.brand);
        paint.setShader(new LinearGradient(0, 0, width, 0,
                new int[]{brand, 0xff0ea5e9, 0xff2dd4bf, 0xffccfbf1, 0xff14b8a6, brand},
                new float[]{0f, .35f, .60f, .68f, .76f, 1f}, Shader.TileMode.REPEAT));
    }

    @Override protected void onDraw(Canvas canvas) {
        canvas.drawColor(0x3014b8a6);
        float radius = getHeight() / 2f;
        canvas.drawRoundRect(-radius, 0, getWidth() * position, getHeight(), radius, radius, paint);
    }

    void start() {
        if (loading) return; // Redirects continue the same trip.
        reset();
        loading = true;
        setVisibility(VISIBLE);
        progress(12);
    }

    void progress(int percent) {
        if (loading) advance(Math.min(.96f, percent / 100f));
    }

    private void advance(float to) {
        if (to <= target) return;
        target = to;
        fill.cancel();
        if (!ValueAnimator.areAnimatorsEnabled()) {
            position = target;
            invalidate();
            return;
        }
        fill.setFloatValues(position, target);
        fill.setDuration(175);
        fill.start();
    }

    void finish() {
        if (!loading) return;
        loading = false;
        if (!ValueAnimator.areAnimatorsEnabled()) {
            reset();
            return;
        }
        advance(1f);
        animate().alpha(0f).setStartDelay(180).setDuration(180).withEndAction(this::reset).start();
    }

    void reset() {
        loading = false;
        animate().cancel();
        wave.cancel();
        fill.cancel();
        position = target = 0f;
        setVisibility(GONE);
        setAlpha(1f);
    }

    @Override public void onVisibilityAggregated(boolean visible) {
        super.onVisibilityAggregated(visible);
        if (!visible || !ValueAnimator.areAnimatorsEnabled()) wave.cancel();
        else if (!wave.isStarted()) wave.start();
    }

    @Override protected void onDetachedFromWindow() {
        reset();
        super.onDetachedFromWindow();
    }
}
