-- Create teacher_classes table
CREATE TABLE IF NOT EXISTS teacher_classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    class_name VARCHAR(10) NOT NULL,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_teacher_class (teacher_id, class_name)
);

-- Add index for better performance
CREATE INDEX idx_teacher_id ON teacher_classes(teacher_id);
CREATE INDEX idx_class_name ON teacher_classes(class_name); 