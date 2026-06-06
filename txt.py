import os
from pathlib import Path
from datetime import datetime

def combine_project_files(output_file='project_dump.txt', 
                          exclude_dirs=None, 
                          exclude_files=None,
                          exclude_extensions=None):
    """
    Объединяет все файлы проекта в один текстовый файл
    """
    # Папки для исключения
    if exclude_dirs is None:
        exclude_dirs = {
            '__pycache__', '.git', '.idea', '.vscode', 
            'node_modules', 'venv', 'env', '.venv',
            'backups', 'tools'
        }
    
    # Файлы для исключения
    if exclude_files is None:
        exclude_files = {
            '.gitignore', '.DS_Store', 'Thumbs.db',
            'project_dump.txt'  # Сам выходной файл
        }
    
    # Расширения для исключения (бинарные файлы)
    if exclude_extensions is None:
        exclude_extensions = {
            '.pyc', '.pyo', '.pyd', '.so', '.dll',
            '.exe', '.bin', '.dat'
        }
    
    # Получаем корневую директорию (где лежит скрипт)
    root_dir = Path('.')
    
    with open(output_file, 'w', encoding='utf-8') as outfile:
        # Заголовок
        outfile.write(f"{'='*80}\n")
        outfile.write(f"PROJECT DUMP\n")
        outfile.write(f"Generated: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}\n")
        outfile.write(f"Root directory: {root_dir.absolute()}\n")
        outfile.write(f"{'='*80}\n\n")
        
        file_count = 0
        total_size = 0
        
        # Проходим по всем файлам
        for filepath in root_dir.rglob('*'):
            # Пропускаем директории
            if filepath.is_dir():
                continue
            
            # Проверяем исключения
            if filepath.name in exclude_files:
                continue
            
            if filepath.parent.name in exclude_dirs:
                continue
            
            if filepath.suffix.lower() in exclude_extensions:
                continue
            
            # Получаем относительный путь
            rel_path = filepath.relative_to(root_dir)
            
            try:
                # Пробуем прочитать файл как текст
                with open(filepath, 'r', encoding='utf-8') as infile:
                    content = infile.read()
                    
                    # Записываем информацию о файле
                    outfile.write(f"\n{'='*80}\n")
                    outfile.write(f"FILE: {rel_path}\n")
                    outfile.write(f"SIZE: {filepath.stat().st_size} bytes\n")
                    outfile.write(f"{'='*80}\n\n")
                    
                    # Записываем содержимое
                    outfile.write(content)
                    outfile.write("\n")
                    
                    file_count += 1
                    total_size += filepath.stat().st_size
                    
            except UnicodeDecodeError:
                # Пропускаем бинарные файлы
                continue
            except Exception as e:
                print(f"Error reading {filepath}: {e}")
                continue
        
        # Футер
        outfile.write(f"\n{'='*80}\n")
        outfile.write(f"END OF PROJECT DUMP\n")
        outfile.write(f"Total files: {file_count}\n")
        outfile.write(f"Total size: {total_size} bytes\n")
        outfile.write(f"{'='*80}\n")
    
    print(f"✓ Создан файл: {output_file}")
    print(f"✓ Всего файлов: {file_count}")
    print(f"✓ Общий размер: {total_size} bytes")

if __name__ == '__main__':
    combine_project_files()
