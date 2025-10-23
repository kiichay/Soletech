"use client"

import { useState } from "react"
import { Modal, View, Text, TextInput, TouchableOpacity, StyleSheet, Alert, ActivityIndicator } from "react-native"
import { Ionicons } from "@expo/vector-icons"

const ForgotPasswordModal = ({ visible, onClose }: {
  visible: boolean;
  onClose: () => void;
}) => {
  const [email, setEmail] = useState("")
  const [loading, setLoading] = useState(false)
  const [message, setMessage] = useState("")
  const [messageType, setMessageType] = useState("")

  const handleSendPassword = async () => {
    if (!email) {
      Alert.alert("Error", "Please enter your email")
      return
    }

    setLoading(true)
    setMessage("")

    try {
      // Replace with your actual API endpoint
      const response = await fetch("http://192.168.1.10:8000/API/forgot_password.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email }),
      })

      const data = await response.json()

      if (response.ok) {
        setMessage(data.message || "Password reset link sent to your email")
        setMessageType("success")
        setEmail("")
      } else {
        setMessage(data.message || "Failed to send password reset")
        setMessageType("error")
      }
    } catch (error) {
      setMessage("Failed to connect to server")
      setMessageType("error")
    } finally {
      setLoading(false)
    }
  }

  const handleClose = () => {
    setEmail("")
    setMessage("")
    setMessageType("")
    onClose()
  }

  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={handleClose}>
      <View style={styles.overlay}>
        <View style={styles.modalContent}>
          <TouchableOpacity style={styles.closeButton} onPress={handleClose}>
            <Ionicons name="close" size={24} color="#4a2c2a" />
          </TouchableOpacity>

          <Text style={styles.modalTitle}>Forgot Password</Text>

          <Text style={styles.label}>Enter Gmail:</Text>
          <TextInput
            style={styles.input}
            placeholder="your@email.com"
            placeholderTextColor="#999"
            keyboardType="email-address"
            value={email}
            onChangeText={setEmail}
            editable={!loading}
          />

          <TouchableOpacity
            style={[styles.submitButton, loading && styles.submitButtonDisabled]}
            onPress={handleSendPassword}
            disabled={loading}
          >
            {loading ? <ActivityIndicator color="white" /> : <Text style={styles.submitButtonText}>Send Password</Text>}
          </TouchableOpacity>

          {message ? (
            <Text style={[styles.message, messageType === "success" ? styles.successMessage : styles.errorMessage]}>
              {message}
            </Text>
          ) : null}
        </View>
      </View>
    </Modal>
  )
}

const styles = StyleSheet.create({
  overlay: {
    flex: 1,
    backgroundColor: "rgba(0, 0, 0, 0.5)",
    justifyContent: "center",
    alignItems: "center",
  },
  modalContent: {
    backgroundColor: "white",
    borderRadius: 15,
    padding: 25,
    width: "85%",
    maxWidth: 400,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 8,
    elevation: 10,
  },
  closeButton: {
    alignSelf: "flex-end",
    marginBottom: 10,
  },
  modalTitle: {
    fontSize: 24,
    fontWeight: "700",
    color: "#4a2c2a",
    marginBottom: 20,
    textAlign: "center",
  },
  label: {
    fontSize: 14,
    fontWeight: "500",
    color: "#4a2c2a",
    marginBottom: 8,
  },
  input: {
    backgroundColor: "#f5f5f5",
    borderRadius: 10,
    padding: 12,
    marginBottom: 20,
    fontSize: 14,
    color: "#4a2c2a",
    borderWidth: 1,
    borderColor: "#e0e0e0",
  },
  submitButton: {
    backgroundColor: "#e19a52",
    borderRadius: 10,
    padding: 14,
    alignItems: "center",
    marginBottom: 15,
  },
  submitButtonDisabled: {
    opacity: 0.6,
  },
  submitButtonText: {
    color: "white",
    fontSize: 16,
    fontWeight: "700",
  },
  message: {
    textAlign: "center",
    fontSize: 14,
    fontWeight: "600",
    marginTop: 10,
  },
  successMessage: {
    color: "#28a745",
  },
  errorMessage: {
    color: "#dc3545",
  },
})

export default ForgotPasswordModal
