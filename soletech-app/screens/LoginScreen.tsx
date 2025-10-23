"use client"

import { useState } from "react"
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ScrollView,
  Image,
  StyleSheet,
  Alert,
  ActivityIndicator,
} from "react-native"
import { Ionicons } from "@expo/vector-icons"
import ForgotPasswordModal from "../components/ForgotPasswordModal"
import RoleSelectionModal from "../components/RoleSelectionModal"

const LoginScreen = ({ navigation,
}: {
  navigation: any;
}) => {
  const [username, setUsername] = useState("")
  const [password, setPassword] = useState("")
  const [showPassword, setShowPassword] = useState(false)
  const [loading, setLoading] = useState(false)
  const [forgotModalVisible, setForgotModalVisible] = useState(false)
  const [roleModalVisible, setRoleModalVisible] = useState(false)
  const [successMessage, setSuccessMessage] = useState("")

  const handleLogin = async () => {
    if (!username || !password) {
      Alert.alert("Error", "Please enter username and password")
      return
    }

    setLoading(true)
    try {
      // Replace with your actual API endpoint
      const response = await fetch("http://192.168.1.10:8000/API/login_mobile.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ username, password }),
      })

      const data = await response.json()

      if (response.ok) {
        Alert.alert("Success", "Login successful!")
        // Navigate to home or dashboard
      } else {
        Alert.alert("Error", data.message || "Invalid username or password")
      }
    } catch (error) {
      Alert.alert("Error", "Failed to connect to server")
    } finally {
      setLoading(false)
    }
  }

  const handleSignupPress = () => {
    setRoleModalVisible(true)
  }

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.contentContainer}>
      {/* Branding Section */}
      <View style={styles.brandingContainer}>
        <Image source={require("../assets/logo.png")} style={styles.logo} resizeMode="contain" />
        <Text style={styles.brandTitle}>Comfort is everything</Text>
        <Text style={styles.brandSubtitle}>Find the best shoes for comfort in your daily activities</Text>
        <Image source={require("../assets/loginsandal.png")} style={styles.productImage} resizeMode="contain" />
      </View>

      {/* Form Section */}
      <View style={styles.formContainer}>
        <Text style={styles.formTitle}>Login</Text>

        {successMessage ? (
          <View style={styles.successMessage}>
            <Text style={styles.successText}>{successMessage}</Text>
          </View>
        ) : null}

        {/* Username Input */}
        <Text style={styles.label}>Username :</Text>
        <TextInput
          style={styles.input}
          placeholder="Username"
          placeholderTextColor="#999"
          value={username}
          onChangeText={setUsername}
          editable={!loading}
        />

        {/* Password Input */}
        <Text style={styles.label}>Password :</Text>
        <View style={styles.passwordContainer}>
          <TextInput
            style={styles.passwordInput}
            placeholder="••••••"
            placeholderTextColor="#999"
            secureTextEntry={!showPassword}
            value={password}
            onChangeText={setPassword}
            editable={!loading}
          />
          <TouchableOpacity style={styles.toggleButton} onPress={() => setShowPassword(!showPassword)}>
            <Ionicons name={showPassword ? "eye-off" : "eye"} size={20} color="#4a2c2a" />
          </TouchableOpacity>
        </View>

        {/* Login Button */}
        <TouchableOpacity
          style={[styles.loginButton, loading && styles.loginButtonDisabled]}
          onPress={handleLogin}
          disabled={loading}
        >
          {loading ? <ActivityIndicator color="white" /> : <Text style={styles.loginButtonText}>Login</Text>}
        </TouchableOpacity>

        {/* Forgot Password Link */}
        <TouchableOpacity onPress={() => setForgotModalVisible(true)}>
          <Text style={styles.forgotLink}>Forgot Password?</Text>
        </TouchableOpacity>

        {/* Signup Section */}
        <View style={styles.signupSection}>
          <Text style={styles.signupText}>
            Don't have an account?{" "}
            <Text style={styles.signupLink} onPress={handleSignupPress}>
              Signup
            </Text>
          </Text>
        </View>
      </View>

      {/* Modals */}
      <ForgotPasswordModal visible={forgotModalVisible} onClose={() => setForgotModalVisible(false)} />
      <RoleSelectionModal
        visible={roleModalVisible}
        onClose={() => setRoleModalVisible(false)}
        onSelectRole={(role) => {
          setRoleModalVisible(false)
          if (role === "buyer") {
            navigation.navigate("BuyerRegister")
          } else if (role === "seller") {
            navigation.navigate("SellerRegister")
          }
        }}
      />
    </ScrollView>
  )
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#c4a079",
  },
  contentContainer: {
    padding: 20,
  },
  brandingContainer: {
    marginBottom: 40,
    alignItems: "center",
  },
  logo: {
    width: 150,
    height: 150,
    marginBottom: 20,
  },
  brandTitle: {
    fontSize: 32,
    fontWeight: "900",
    color: "#000",
    marginBottom: 10,
    textAlign: "center",
  },
  brandSubtitle: {
    fontSize: 16,
    color: "#4a2c2a",
    marginBottom: 20,
    textAlign: "center",
    maxWidth: 300,
  },
  productImage: {
    width: 250,
    height: 250,
  },
  formContainer: {
    backgroundColor: "#f1c493ff",
    borderRadius: 25,
    padding: 30,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.2,
    shadowRadius: 32,
    elevation: 5,
  },
  formTitle: {
    fontSize: 36,
    fontWeight: "700",
    color: "white",
    textAlign: "center",
    marginBottom: 20,
  },
  label: {
    fontSize: 14,
    fontWeight: "500",
    color: "#4a2c2a",
    marginBottom: 8,
  },
  input: {
    backgroundColor: "#fff",
    borderRadius: 12,
    padding: 14,
    marginBottom: 20,
    fontSize: 16,
    color: "#4a2c2a",
  },
  passwordContainer: {
    position: "relative",
    marginBottom: 20,
  },
  passwordInput: {
    backgroundColor: "#fff",
    borderRadius: 12,
    padding: 14,
    fontSize: 16,
    color: "#4a2c2a",
    paddingRight: 50,
  },
  toggleButton: {
    position: "absolute",
    right: 15,
    top: "50%",
    transform: [{ translateY: -10 }],
  },
  loginButton: {
    backgroundColor: "#e19a52",
    borderRadius: 12,
    padding: 16,
    alignItems: "center",
    marginBottom: 15,
    borderWidth: 1,
    borderColor: "#4a2c2a",
  },
  loginButtonDisabled: {
    opacity: 0.6,
  },
  loginButtonText: {
    color: "white",
    fontSize: 16,
    fontWeight: "700",
  },
  forgotLink: {
    color: "#4a2c2a",
    fontSize: 14,
    fontWeight: "700",
    textDecorationLine: "underline",
    textAlign: "center",
    marginBottom: 20,
  },
  signupSection: {
    marginTop: 20,
    alignItems: "center",
  },
  signupText: {
    fontSize: 14,
    color: "#000",
  },
  signupLink: {
    color: "#4a2c2a",
    fontWeight: "700",
    textDecorationLine: "underline",
  },
  successMessage: {
    backgroundColor: "#d4edda",
    borderRadius: 6,
    padding: 10,
    marginBottom: 15,
  },
  successText: {
    color: "#155724",
    textAlign: "center",
    fontWeight: "600",
  },
})

export default LoginScreen
