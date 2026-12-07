package id.hormonegrowth.pos;

import android.Manifest;
import android.app.AlertDialog;
import android.bluetooth.BluetoothAdapter;
import android.bluetooth.BluetoothDevice;
import android.bluetooth.BluetoothSocket;
import android.content.Context;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.os.Build;
import android.os.Bundle;
import android.util.Base64;
import android.webkit.JavascriptInterface;
import com.getcapacitor.BridgeActivity;
import com.google.mlkit.vision.codescanner.GmsBarcodeScanning;
import java.io.OutputStream;
import java.util.ArrayList;
import java.util.List;
import java.util.UUID;

/**
 * The web app calls window.HgNative.print(id, base64) / choose(id); the result comes back through
 * window.__hgDone(id, ok, message). Raw ESC/POS goes to a paired Bluetooth (SPP) printer that is picked once.
 * Only the configured server is allowed to load in this WebView (allowNavigation), so only it can reach this.
 */
public class MainActivity extends BridgeActivity {
    private static final UUID SPP = UUID.fromString("00001101-0000-1000-8000-00805F9B34FB");
    private static final int REQ_BT = 77;

    private String pendingId, pendingData;   // waiting for the Bluetooth permission dialog

    @Override
    public void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        getBridge().getWebView().addJavascriptInterface(new Object() {
            @JavascriptInterface public void print(String id, String base64) { start(id, base64); }
            @JavascriptInterface public void choose(String id) { start(id, null); }
            @JavascriptInterface public void scan(String id) { scanCode(id); }
        }, "HgNative");
    }

    /** Google's code scanner: its own camera screen, no camera permission or HTTPS needed. Returns the raw code. */
    private void scanCode(String id) {
        runOnUiThread(() -> GmsBarcodeScanning.getClient(this).startScan()
            .addOnSuccessListener(b -> done(id, true, String.valueOf(b.getRawValue()).replaceAll("[^A-Za-z0-9. -]", "")))
            .addOnCanceledListener(() -> done(id, false, "batal"))
            .addOnFailureListener(e -> done(id, false, "Pemindai tidak tersedia di HP ini (butuh Google Play Services).")));
    }

    private SharedPreferences prefs() { return getSharedPreferences("btprint", Context.MODE_PRIVATE); }

    private void done(String id, boolean ok, String message) {
        String js = "window.__hgDone&&window.__hgDone(" + id + "," + ok + ",'" + message.replaceAll("[\\r\\n\\\\']", " ") + "')";
        runOnUiThread(() -> getBridge().getWebView().evaluateJavascript(js, null));
    }

    private void start(String id, String data) {
        if (Build.VERSION.SDK_INT >= 31 && checkSelfPermission(Manifest.permission.BLUETOOTH_CONNECT) != PackageManager.PERMISSION_GRANTED) {
            pendingId = id; pendingData = data;
            runOnUiThread(() -> requestPermissions(new String[] { Manifest.permission.BLUETOOTH_CONNECT }, REQ_BT));
            return;
        }
        run(id, data);
    }

    @Override
    public void onRequestPermissionsResult(int code, String[] perms, int[] results) {
        if (code != REQ_BT) { super.onRequestPermissionsResult(code, perms, results); return; }
        String id = pendingId, data = pendingData;
        pendingId = null; pendingData = null;
        if (id == null) return;
        if (results.length > 0 && results[0] == PackageManager.PERMISSION_GRANTED) run(id, data);
        else done(id, false, "Izin Bluetooth ditolak. Izinkan di pengaturan aplikasi.");
    }

    private void run(String id, String data) {
        BluetoothAdapter adapter = BluetoothAdapter.getDefaultAdapter();
        if (adapter == null || !adapter.isEnabled()) { done(id, false, "Bluetooth HP belum menyala."); return; }
        String saved = prefs().getString("printer", null);
        if (data != null && saved != null) { send(id, adapter, saved, data); return; }
        pick(id, adapter, data);
    }

    private void pick(String id, BluetoothAdapter adapter, String data) {
        List<BluetoothDevice> devices = new ArrayList<>(adapter.getBondedDevices());
        if (devices.isEmpty()) { done(id, false, "Belum ada printer yang dipasangkan. Pasangkan dulu di Pengaturan Bluetooth HP."); return; }
        String[] names = new String[devices.size()];
        for (int i = 0; i < names.length; i++) names[i] = devices.get(i).getName() + "\n" + devices.get(i).getAddress();
        runOnUiThread(() -> new AlertDialog.Builder(this)
            .setTitle("Pilih printer struk")
            .setItems(names, (d, which) -> {
                String address = devices.get(which).getAddress();
                prefs().edit().putString("printer", address).apply();
                if (data == null) done(id, true, ""); else send(id, adapter, address, data);
            })
            .setOnCancelListener(d -> done(id, false, "Pilih printer dibatalkan."))
            .show());
    }

    private void send(String id, BluetoothAdapter adapter, String address, String base64) {
        new Thread(() -> {
            BluetoothSocket socket = null;
            try {
                adapter.cancelDiscovery();
                socket = adapter.getRemoteDevice(address).createRfcommSocketToServiceRecord(SPP);
                socket.connect();
                OutputStream out = socket.getOutputStream();
                out.write(Base64.decode(base64, Base64.DEFAULT));
                out.flush();
                Thread.sleep(400);   // let the printer drain its buffer before the link closes
                done(id, true, "");
            } catch (Exception e) {
                prefs().edit().remove("printer").apply();   // a dead address would trap every later print
                done(id, false, "Printer tidak terhubung. Nyalakan printer, pasangkan di Bluetooth HP, lalu coba lagi.");
            } finally {
                try { if (socket != null) socket.close(); } catch (Exception ignored) { }
            }
        }).start();
    }
}
