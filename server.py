#!/usr/bin/env python3
import http.server
import socketserver
import os

PORT = 8000

class MyHTTPRequestHandler(http.server.SimpleHTTPRequestHandler):
    def do_GET(self):
        # 处理根路径和默认文件
        if self.path == '/' or self.path == '':
            self.path = '/index.html'
        
        # 检查文件是否存在
        file_path = self.translate_path(self.path)
        if not os.path.exists(file_path):
            # 如果文件不存在，尝试index.php
            if os.path.exists(os.path.join(os.path.dirname(file_path), 'index.php')):
                self.path = os.path.join(os.path.dirname(self.path), 'index.php')
        
        return super().do_GET()

    def translate_path(self, path):
        # 处理路径，确保安全
        path = super().translate_path(path)
        # 确保路径在当前目录下
        if not path.startswith(os.getcwd()):
            path = os.path.join(os.getcwd(), os.path.basename(path))
        return path

# 设置服务器
Handler = MyHTTPRequestHandler
httpd = socketserver.TCPServer(("", PORT), Handler)

print(f"Serving HTTP on 0.0.0.0 port {PORT} (http://localhost:{PORT}/) ...")
print(f"网站根目录: {os.getcwd()}")
print(f"按 Ctrl+C 停止服务器")

try:
    httpd.serve_forever()
except KeyboardInterrupt:
    print("\n服务器已停止")
    httpd.shutdown()
    httpd.server_close()